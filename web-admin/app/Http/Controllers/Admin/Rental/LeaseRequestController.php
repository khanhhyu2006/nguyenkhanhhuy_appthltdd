<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReplyLeaseRequest as ReplyLeaseRequestData;
use App\Models\Invoice;
use App\Models\LeaseRequest as LeaseRequestModel;
use App\Services\DepositLedgerService;
use Illuminate\Http\RedirectResponse;

/** Xử lý phản hồi yêu cầu gia hạn hoặc trả phòng của người thuê (kèm cấn trừ cọc tháng cuối nếu đủ điều kiện). */
class LeaseRequestController extends Controller
{
    public function __construct(private readonly DepositLedgerService $depositLedger) {}

    /** Chấp nhận hoặc từ chối yêu cầu đang chờ thuộc hợp đồng của chủ trọ. */
    public function replyLeaseRequest(ReplyLeaseRequestData $request, int $leaseRequest): RedirectResponse
    {
        $data = $request->validated();
        $record = LeaseRequestModel::query()->with('lease')
            ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->where('status', 'pending')->findOrFail($leaseRequest);
        $record->fill($data)->save();

        $message = 'Đã phản hồi yêu cầu của người thuê.';

        if ($record->status === 'accepted' && $record->request_type === 'move_out' && $record->lease) {
            $lease = $record->lease;
            if ($this->depositLedger->qualifiesForLastMonthOffset($lease, $record)) {
                $finalMonth = $record->requested_date->format('Y-m').'-01';
                $finalInvoice = Invoice::query()
                    ->where('lease_id', $lease->id)
                    ->whereDate('period', $finalMonth)
                    ->whereNull('paid_at')
                    ->first();

                if ($finalInvoice) {
                    $tx = $this->depositLedger->applyLastMonthOffsetIfEligible($lease, $finalInvoice, $record, $request->user()->id);
                    if ($tx) {
                        $message = sprintf(
                            'Đã đồng ý trả phòng và tự động cấn trừ %s ₫ tiền cọc vào phiếu thu tháng cuối (%s).',
                            number_format(abs((int) $tx->amount), 0, ',', '.'),
                            $record->requested_date->format('Y-m'),
                        );
                    }
                } else {
                    $message = sprintf(
                        'Đã đồng ý trả phòng. Khách báo trước đủ %d ngày nên tiền cọc sẽ tự động cấn trừ khi lập phiếu thu tháng %s.',
                        (int) ($lease->move_out_notice_days ?? 30),
                        $record->requested_date->format('Y-m'),
                    );
                }
            }
        }

        return back()->with('status', $message);
    }
}
