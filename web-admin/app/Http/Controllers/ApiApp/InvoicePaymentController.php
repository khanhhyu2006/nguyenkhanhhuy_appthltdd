<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\PayInvoiceRequest;
use App\Models\Invoice;
use App\Models\Lease;
use App\Services\MoMoPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Xử lý thanh toán phiếu thu tiền trọ trực tiếp từ ứng dụng người thuê và cổng MoMo. */
class InvoicePaymentController extends Controller
{
    public function __construct(private readonly MoMoPaymentService $momo) {}

    /** Gửi thông tin người thuê tự khai đã thanh toán để chủ trọ đối chiếu và xác nhận. */
    public function pay(PayInvoiceRequest $request, int $invoice): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $submission = DB::transaction(function () use ($user, $invoice, $data): array {
            $record = $this->findAccessibleInvoiceForTenant($invoice, $user->id);
            abort_if($record->paid_at !== null, 409, 'Phiếu thu này đã được thanh toán trước đó.');
            abort_if(
                $record->paid_by_user_id !== null && $record->payment_method !== null,
                409,
                'Báo thanh toán của bạn đang chờ chủ trọ xác nhận.',
            );

            $roomCode = preg_replace('/[^A-Za-z0-9]/', '', (string) ($record->lease->room->code ?? 'PHONG')) ?: 'PHONG';
            $reference = filled($data['payment_reference'] ?? null)
                ? trim($data['payment_reference'])
                : sprintf('APP-%s-HD%d-%s', strtoupper($roomCode), $record->id, now()->format('YmdHis'));

            $record->payment_method = $data['payment_method'];
            $record->payment_reference = $reference;
            $record->payment_note = filled($data['payment_note'] ?? null) ? trim($data['payment_note']) : null;
            $record->paid_by_user_id = $user->id;
            $record->save();

            return [
                'id' => $record->id,
                'paid_at' => null,
                'payment_status' => 'pending_confirmation',
                'payment_method' => $record->payment_method,
                'payment_reference' => $record->payment_reference,
                'payment_note' => $record->payment_note,
                'total' => $this->computeNetTotal($record),
            ];
        });

        return response()->json([
            'message' => sprintf(
                'Đã gửi báo thanh toán %s ₫ · Mã giao dịch: %s. Phiếu đang chờ chủ trọ xác nhận đã nhận tiền.',
                number_format($submission['total'], 0, ',', '.'),
                $submission['payment_reference'],
            ),
            'invoice' => $submission,
        ]);
    }

    /** Tạo phiên thanh toán MoMo (API v2) với số tiền hóa đơn khóa sẵn để khách không cần nhập tay. */
    public function createMomo(Request $request, int $invoice): JsonResponse
    {
        $user = $request->user();
        $record = $this->findAccessibleInvoiceForTenant($invoice, $user->id, false);
        abort_if($record->paid_at !== null, 409, 'Phiếu thu này đã được thanh toán trước đó.');

        $amount = $this->computeNetTotal($record);
        if ($amount < 1000 || $amount > 50000000) {
            return response()->json([
                'message' => 'Số tiền thanh toán qua MoMo phải từ 1.000 ₫ đến 50.000.000 ₫.',
            ], 422);
        }

        $roomCode = preg_replace('/[^A-Za-z0-9]/', '', (string) ($record->lease->room->code ?? 'PHONG')) ?: 'PHONG';
        $period = $record->period->format('Y-m');
        $orderId = sprintf('NT%d_%d', $record->id, now()->timestamp);
        $requestId = $orderId.'_R';
        $orderInfo = sprintf('Thanh toan tien phong %s ky %s', strtoupper($roomCode), $period);

        $result = $this->momo->createPayment(
            $record->id,
            $amount,
            $orderInfo,
            $orderId,
            $requestId,
            ['invoice_id' => $record->id, 'user_id' => $user->id],
        );

        if ((int) ($result['result_code'] ?? -1) !== 0 || empty($result['pay_url'])) {
            return response()->json([
                'message' => ($result['message'] ?? '') !== ''
                    ? 'Không khởi tạo được thanh toán MoMo: '.$result['message']
                    : 'Không khởi tạo được phiên thanh toán MoMo. Vui lòng thử lại.',
            ], 502);
        }

        $record->payment_reference = $result['order_id'];
        $record->save();

        return response()->json([
            'order_id' => $result['order_id'],
            'request_id' => $result['request_id'],
            'amount' => $result['amount'],
            'order_info' => $result['order_info'],
            'pay_url' => $result['pay_url'],
            'deeplink' => $result['deeplink'],
            'qr_code_url' => $result['qr_code_url'],
            'short_link' => $result['short_link'],
        ]);
    }

    /** Kiểm tra kết quả giao dịch MoMo và tự động gạch nợ phiếu thu nếu đã thanh toán thành công. */
    public function queryMomo(Request $request, int $invoice): JsonResponse
    {
        $user = $request->user();
        $record = $this->findAccessibleInvoiceForTenant($invoice, $user->id, false);

        if ($record->paid_at !== null) {
            return response()->json([
                'paid' => true,
                'message' => 'Phiếu thu đã được thanh toán.',
                'invoice' => $this->formatPaidPayload($record),
            ]);
        }

        $orderId = trim((string) ($request->input('order_id') ?: $record->payment_reference));
        if ($orderId === '') {
            return response()->json([
                'paid' => false,
                'message' => 'Chưa tìm thấy mã giao dịch MoMo cho phiếu thu này.',
            ], 422);
        }

        $status = $this->momo->queryPayment($orderId, $orderId.'_Q'.now()->timestamp);
        if ((int) ($status['result_code'] ?? -1) !== 0) {
            return response()->json([
                'paid' => false,
                'result_code' => $status['result_code'] ?? -1,
                'message' => 'Giao dịch MoMo chưa hoàn tất. Vui lòng hoàn tất trên ví MoMo rồi kiểm tra lại.',
            ]);
        }

        $reference = filled($status['trans_id'] ?? null) ? (string) $status['trans_id'] : $orderId;
        $paid = DB::transaction(fn (): array => $this->markPaidByMomo($record->id, $reference, $user->id));

        return response()->json([
            'paid' => true,
            'message' => sprintf(
                'Thanh toán MoMo thành công %s ₫ · Mã giao dịch: %s.',
                number_format($paid['total'], 0, ',', '.'),
                $paid['payment_reference'],
            ),
            'invoice' => $paid,
        ]);
    }

    /** Nhận IPN webhook từ máy chủ MoMo để xác nhận thanh toán tự động. */
    public function momoIpn(Request $request): Response
    {
        $payload = $request->all();
        if (! $this->momo->verifyCallbackSignature($payload)) {
            return response('Invalid signature', 400);
        }

        if ((int) ($payload['resultCode'] ?? -1) === 0) {
            $this->settleFromCallback($payload);
        }

        return response()->noContent();
    }

    /** Trang nhận kết quả khi người dùng thanh toán xong và được MoMo chuyển hướng về. */
    public function momoReturn(Request $request): Response
    {
        $payload = $request->query();
        $resultCode = (int) ($payload['resultCode'] ?? -1);
        $validSignature = $this->momo->verifyCallbackSignature($payload);

        if ($validSignature && $resultCode === 0) {
            $this->settleFromCallback($payload);
        }

        $success = $validSignature && $resultCode === 0;
        $amount = number_format((int) ($payload['amount'] ?? 0), 0, ',', '.');
        $orderId = e((string) ($payload['orderId'] ?? ''));
        $transId = e((string) ($payload['transId'] ?? $orderId));
        $title = $success ? 'Thanh toán MoMo thành công' : 'Giao dịch MoMo chưa hoàn tất';
        $detail = $success
            ? "Đã ghi nhận thanh toán {$amount} ₫ (Mã GD: {$transId}). Bạn có thể quay lại ứng dụng Nhà Trọ."
            : e((string) ($payload['message'] ?? 'Giao dịch đã bị hủy hoặc chưa hoàn tất. Bạn có thể quay lại ứng dụng Nhà Trọ để thử lại.'));
        $accent = $success ? '#15803D' : '#B91C1C';

        $html = <<<HTML
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title}</title>
<style>
body{margin:0;font-family:system-ui,-apple-system,sans-serif;background:#f3f6f4;color:#122922;display:grid;place-items:center;min-height:100vh;padding:20px}
.card{max-width:420px;width:100%;background:#fff;border:1px solid #dfe7e2;border-radius:18px;padding:24px;box-shadow:0 6px 20px rgba(14,41,32,.08);text-align:center}
h1{font-size:20px;margin:0 0 10px;color:{$accent}}
p{margin:0 0 14px;line-height:1.5;color:#3e574f;font-size:15px}
.ref{display:inline-block;background:#f7faf8;border:1px solid #dfe7e2;border-radius:10px;padding:8px 12px;font-weight:700;font-size:13px}
</style>
</head>
<body>
<div class="card">
<h1>{$title}</h1>
<p>{$detail}</p>
<div class="ref">Mã đơn: {$orderId}</div>
</div>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** Tìm phiếu thu và xác nhận người thuê hiện tại có quyền truy cập hợp đồng đó. */
    private function findAccessibleInvoiceForTenant(int $invoiceId, int $userId, bool $lock = true): Invoice
    {
        $query = Invoice::query()->with('lease.room');
        if ($lock) {
            $query->lockForUpdate();
        }
        $record = $query->find($invoiceId);
        abort_unless($record, 404, 'Không tìm thấy phiếu thu.');

        $hasAccess = Lease::query()
            ->whereKey($record->lease_id)
            ->accessibleToTenant($userId)
            ->exists();
        abort_unless($hasAccess, 404, 'Không tìm thấy phiếu thu.');

        return $record;
    }

    /** Tính số tiền còn phải thanh toán của phiếu thu sau khi trừ tiền cọc đã cấn trừ. */
    private function computeNetTotal(Invoice $record): int
    {
        $grossTotal = (int) $record->rent + (int) $record->electricity_cost + (int) $record->water_cost + (int) $record->service_cost;

        return max(0, $grossTotal - (int) $record->deposit_offset_amount);
    }

    /**
     * Khớp hóa đơn từ callback MoMo (dựa theo extraData hoặc orderId) và gạch nợ idempotent.
     *
     * @param  array<string, mixed>  $payload
     */
    private function settleFromCallback(array $payload): void
    {
        $extraJson = base64_decode((string) ($payload['extraData'] ?? ''), true);
        $extra = is_string($extraJson) ? json_decode($extraJson, true) : null;
        $invoiceId = is_array($extra) && isset($extra['invoice_id']) ? (int) $extra['invoice_id'] : null;
        $userId = is_array($extra) && isset($extra['user_id']) ? (int) $extra['user_id'] : null;
        $orderId = (string) ($payload['orderId'] ?? '');
        $transId = (string) ($payload['transId'] ?? $orderId);

        DB::transaction(function () use ($invoiceId, $userId, $orderId, $transId): void {
            $record = $invoiceId
                ? Invoice::query()->lockForUpdate()->find($invoiceId)
                : Invoice::query()->where('payment_reference', $orderId)->lockForUpdate()->first();

            if (! $record || $record->paid_at !== null) {
                return;
            }

            $this->markPaidByMomo($record->id, $transId !== '' ? $transId : $orderId, $userId);
        });
    }

    /**
     * Đánh dấu phiếu thu đã thanh toán qua cổng MoMo trong transaction.
     *
     * @return array<string, mixed>
     */
    private function markPaidByMomo(int $invoiceId, string $reference, ?int $userId): array
    {
        $record = Invoice::query()->lockForUpdate()->findOrFail($invoiceId);
        if ($record->paid_at === null) {
            $record->paid_at = now();
            $record->payment_method = 'momo';
            $record->payment_reference = $reference;
            $record->payment_note = 'Thanh toán trực tuyến qua cổng MoMo.';
            $record->paid_by_user_id = $userId;
            $record->save();
        }

        return $this->formatPaidPayload($record);
    }

    /**
     * Chuẩn hóa dữ liệu biên lai trả về cho app sau khi thanh toán.
     *
     * @return array<string, mixed>
     */
    private function formatPaidPayload(Invoice $record): array
    {
        return [
            'id' => $record->id,
            'paid_at' => $record->paid_at?->toDateTimeString(),
            'payment_method' => $record->payment_method,
            'payment_reference' => $record->payment_reference,
            'payment_note' => $record->payment_note,
            'deposit_offset_amount' => (int) $record->deposit_offset_amount,
            'total' => $this->computeNetTotal($record),
        ];
    }
}
