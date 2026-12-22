<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Lease;
use App\Services\AuditLogger;
use App\Services\DepositLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Quản lý Sổ cái Tiền cọc & thao tác cấn trừ / điều chỉnh cọc trên Web Admin. */
class DepositController extends Controller
{
    public function __construct(
        private readonly DepositLedgerService $depositLedger,
        private readonly AuditLogger $audit,
    ) {}

    /** Chủ trọ thực hiện cấn trừ tiền cọc trực tiếp vào một phiếu thu chưa thanh toán. */
    public function offsetInvoice(Request $request, int $lease): RedirectResponse
    {
        $record = Lease::query()
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);

        $data = $request->validate([
            'invoice_id' => ['required', 'integer'],
            'type' => ['required', 'in:last_month_offset,overdue_auto_offset,manual_offset'],
            'amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $transaction = $this->depositLedger->applyOffsetToInvoice(
            $record->id,
            (int) $data['invoice_id'],
            isset($data['amount']) ? (int) $data['amount'] : null,
            $data['type'],
            $data['reason'],
            $request->user()->id,
        );

        $offsetAmount = abs((int) $transaction->amount);

        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'deposit.offset',
            'lease',
            $record->id,
            sprintf('Cấn trừ %s ₫ tiền cọc vào phiếu thu #%d (%s).', number_format($offsetAmount, 0, ',', '.'), $transaction->invoice_id, $data['type']),
        );

        return back()->with(
            'status',
            sprintf(
                'Đã cấn trừ %s ₫ tiền cọc vào phiếu thu #%d · Số dư cọc còn lại: %s ₫ (đã gửi thông báo biến động cho khách).',
                number_format($offsetAmount, 0, ',', '.'),
                $transaction->invoice_id,
                number_format((int) $transaction->balance_after, 0, ',', '.'),
            ),
        );
    }

    /** Chủ trọ ghi nhận khấu trừ thiệt hại, hoàn trả cọc hoặc bổ sung thêm cọc. */
    public function adjust(Request $request, int $lease): RedirectResponse
    {
        $record = Lease::query()
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);

        $data = $request->validate([
            'type' => ['required', 'in:deduction,refund,top_up'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $transaction = $this->depositLedger->recordAdjustment(
            $record->id,
            $data['type'],
            (int) $data['amount'],
            $data['reason'],
            $request->user()->id,
        );

        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'deposit.adjust',
            'lease',
            $record->id,
            sprintf('Điều chỉnh sổ cọc (%s: %s ₫) · %s', $data['type'], number_format((int) $data['amount'], 0, ',', '.'), $data['reason']),
        );

        return back()->with(
            'status',
            sprintf(
                'Đã cập nhật sổ cái tiền cọc · Số dư cọc còn lại: %s ₫ (đã đồng bộ thông báo tới người thuê).',
                number_format((int) $transaction->balance_after, 0, ',', '.'),
            ),
        );
    }

    /** Hiển thị trang xác nhận quét tự động cấn trừ cọc quá hạn riêng khỏi trang danh sách hợp đồng. */
    public function runOverdueForm(Request $request): View
    {
        $leases = Lease::query()
            ->with('room')
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->where('auto_offset_overdue', true)
            ->where('deposit_balance', '>', 0)
            ->whereNull('settled_at')
            ->orderBy('ends_on')
            ->get();

        return view('admin.leases.run-overdue', compact('leases'));
    }

    /** Chạy kiểm tra và tự động cấn trừ các phiếu thu quá hạn theo cấu hình từng hợp đồng. */
    public function runOverdue(Request $request): RedirectResponse
    {
        $count = $this->depositLedger->processOverdueOffsetsForOwner($request->user()->id);

        $message = $count > 0
            ? "Đã tự động cấn trừ tiền cọc cho {$count} phiếu thu quá hạn và gửi thông báo biến động số dư cọc cho khách."
            : 'Hiện chưa có phiếu thu quá hạn nào đến ngưỡng tự động cấn trừ tiền cọc.';

        return redirect()->route('rentals.section', ['section' => 'leases'])->with('status', $message);
    }
}
