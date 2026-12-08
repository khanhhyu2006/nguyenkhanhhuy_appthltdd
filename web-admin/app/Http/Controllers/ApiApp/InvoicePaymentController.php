<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\PayInvoiceRequest;
use App\Models\Invoice;
use App\Models\Lease;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Xử lý thanh toán phiếu thu tiền trọ trực tiếp từ ứng dụng người thuê. */
class InvoicePaymentController extends Controller
{
    /** Ghi nhận thanh toán trực tuyến cho hóa đơn thuộc hợp đồng của người thuê hoặc người ở ghép. */
    public function pay(PayInvoiceRequest $request, int $invoice): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $paid = DB::transaction(function () use ($user, $invoice, $data): array {
            $record = Invoice::query()->with('lease.room')->lockForUpdate()->find($invoice);
            abort_unless($record, 404, 'Không tìm thấy phiếu thu.');

            $hasAccess = Lease::query()
                ->whereKey($record->lease_id)
                ->accessibleToTenant($user->id)
                ->exists();
            abort_unless($hasAccess, 404, 'Không tìm thấy phiếu thu.');
            abort_if($record->paid_at !== null, 409, 'Phiếu thu này đã được thanh toán trước đó.');

            $roomCode = preg_replace('/[^A-Za-z0-9]/', '', (string) ($record->lease->room->code ?? 'PHONG')) ?: 'PHONG';
            $reference = filled($data['payment_reference'] ?? null)
                ? trim($data['payment_reference'])
                : sprintf('APP-%s-HD%d-%s', strtoupper($roomCode), $record->id, now()->format('YmdHis'));

            $record->paid_at = now();
            $record->payment_method = $data['payment_method'];
            $record->payment_reference = $reference;
            $record->payment_note = filled($data['payment_note'] ?? null) ? trim($data['payment_note']) : null;
            $record->paid_by_user_id = $user->id;
            $record->save();

            $grossTotal = (int) $record->rent + (int) $record->electricity_cost + (int) $record->water_cost + (int) $record->service_cost;
            $total = max(0, $grossTotal - (int) $record->deposit_offset_amount);

            return [
                'id' => $record->id,
                'paid_at' => $record->paid_at->toDateTimeString(),
                'payment_method' => $record->payment_method,
                'payment_reference' => $record->payment_reference,
                'payment_note' => $record->payment_note,
                'deposit_offset_amount' => (int) $record->deposit_offset_amount,
                'total' => $total,
            ];
        });

        return response()->json([
            'message' => sprintf(
                'Thanh toán thành công %s ₫ · Mã giao dịch: %s.',
                number_format($paid['total'], 0, ',', '.'),
                $paid['payment_reference'],
            ),
            'invoice' => $paid,
        ]);
    }
}
