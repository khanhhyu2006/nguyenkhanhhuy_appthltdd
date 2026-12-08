<?php

namespace App\Services;

use App\Models\DepositTransaction;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\LeaseRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Nghiệp vụ Sổ cái & Cấn trừ Tiền cọc Linh hoạt (Deposit Ledger & Offset).
 */
class DepositLedgerService
{
    /** Khởi tạo số dư cọc và dòng sổ cái đầu tiên khi tạo hợp đồng mới. */
    public function recordInitialDeposit(Lease $lease, ?int $actorId = null): void
    {
        $deposit = (int) $lease->deposit;
        $lease->deposit_balance = $deposit;
        $lease->save();

        if ($deposit <= 0) {
            return;
        }

        if ($lease->depositTransactions()->where('type', 'initial')->exists()) {
            return;
        }

        $lease->depositTransactions()->create([
            'actor_id' => $actorId,
            'type' => 'initial',
            'amount' => $deposit,
            'balance_after' => $deposit,
            'reason' => 'Nhận tiền cọc ban đầu theo hợp đồng thuê.',
        ]);
    }

    /**
     * Cấn trừ tiền cọc trực tiếp vào một phiếu thu chưa thanh toán (có khóa giao dịch chống trừ âm).
     */
    public function applyOffsetToInvoice(
        int $leaseId,
        int $invoiceId,
        ?int $requestedAmount,
        string $type,
        string $reason,
        ?int $actorId = null,
    ): DepositTransaction {
        return DB::transaction(function () use ($leaseId, $invoiceId, $requestedAmount, $type, $reason, $actorId): DepositTransaction {
            $lease = Lease::query()->lockForUpdate()->findOrFail($leaseId);
            $invoice = Invoice::query()->where('lease_id', $lease->id)->lockForUpdate()->findOrFail($invoiceId);

            if ($invoice->paid_at !== null) {
                throw ValidationException::withMessages(['invoice_id' => 'Phiếu thu này đã được thanh toán, không thể cấn trừ thêm.']);
            }

            $balance = (int) $lease->deposit_balance;
            if ($balance <= 0) {
                throw ValidationException::withMessages(['amount' => 'Số dư tiền cọc của hợp đồng hiện đã bằng 0 ₫.']);
            }

            $grossTotal = (int) $invoice->rent + (int) $invoice->electricity_cost + (int) $invoice->water_cost + (int) $invoice->service_cost;
            $alreadyOffset = (int) $invoice->deposit_offset_amount;
            $remainingDue = max(0, $grossTotal - $alreadyOffset);

            if ($remainingDue <= 0) {
                throw ValidationException::withMessages(['invoice_id' => 'Phiếu thu này không còn số tiền cần cấn trừ.']);
            }

            $desired = $requestedAmount === null || $requestedAmount <= 0 ? $remainingDue : $requestedAmount;
            $offset = min($desired, $balance, $remainingDue);

            $lease->deposit_balance = $balance - $offset;
            $lease->save();

            $invoice->deposit_offset_amount = $alreadyOffset + $offset;
            $newRemaining = max(0, $grossTotal - (int) $invoice->deposit_offset_amount);
            if ($newRemaining === 0) {
                $invoice->paid_at = now();
                $invoice->payment_method = 'deposit_offset';
                $invoice->payment_reference = sprintf('COC-HD%d-%s', $invoice->id, now()->format('YmdHis'));
                $invoice->payment_note = $reason;
            }
            $invoice->save();

            return $lease->depositTransactions()->create([
                'invoice_id' => $invoice->id,
                'actor_id' => $actorId,
                'type' => $type,
                'amount' => -$offset,
                'balance_after' => (int) $lease->deposit_balance,
                'reason' => trim($reason),
            ]);
        });
    }

    /**
     * Ghi nhận điều chỉnh tiền cọc (khấu trừ thiệt hại, hoàn trả cọc hoặc bổ sung cọc).
     */
    public function recordAdjustment(int $leaseId, string $type, int $amount, string $reason, ?int $actorId = null): DepositTransaction
    {
        return DB::transaction(function () use ($leaseId, $type, $amount, $reason, $actorId): DepositTransaction {
            $lease = Lease::query()->lockForUpdate()->findOrFail($leaseId);
            $balance = (int) $lease->deposit_balance;

            if ($type === 'top_up') {
                $signedAmount = $amount;
                $newBalance = $balance + $amount;
            } else {
                if ($amount > $balance) {
                    throw ValidationException::withMessages([
                        'amount' => sprintf('Số tiền khấu trừ/hoàn trả vượt quá số dư cọc hiện tại (%s ₫).', number_format($balance, 0, ',', '.')),
                    ]);
                }
                $signedAmount = -$amount;
                $newBalance = $balance - $amount;
            }

            $lease->deposit_balance = $newBalance;
            $lease->save();

            return $lease->depositTransactions()->create([
                'actor_id' => $actorId,
                'type' => $type,
                'amount' => $signedAmount,
                'balance_after' => $newBalance,
                'reason' => trim($reason),
            ]);
        });
    }

    /**
     * Kiểm tra một yêu cầu báo nghỉ có đủ điều kiện báo trước tối thiểu N ngày để cấn trừ cọc tháng cuối không.
     */
    public function qualifiesForLastMonthOffset(Lease $lease, LeaseRequest $moveOutRequest): bool
    {
        if (! $lease->allow_last_month_offset || (int) $lease->deposit_balance <= 0) {
            return false;
        }
        if ($moveOutRequest->request_type !== 'move_out') {
            return false;
        }

        $noticeDate = ($moveOutRequest->created_at ?? now())->copy()->startOfDay();
        $moveOutDate = $moveOutRequest->requested_date->copy()->startOfDay();
        $daysNotice = $noticeDate->diffInDays($moveOutDate, false);

        return $daysNotice >= (int) ($lease->move_out_notice_days ?? 30);
    }

    /**
     * Tự động cấn trừ cọc vào phiếu thu tháng cuối khi khách đã được duyệt báo nghỉ trước >= 30 ngày.
     */
    public function applyLastMonthOffsetIfEligible(Lease $lease, Invoice $invoice, ?LeaseRequest $moveOutRequest = null, ?int $actorId = null): ?DepositTransaction
    {
        if (! $lease->allow_last_month_offset || (int) $lease->deposit_balance <= 0 || $invoice->paid_at !== null) {
            return null;
        }

        $request = $moveOutRequest ?? LeaseRequest::query()
            ->where('lease_id', $lease->id)
            ->where('request_type', 'move_out')
            ->where('status', 'accepted')
            ->latest('id')
            ->first();

        if (! $request || ! $this->qualifiesForLastMonthOffset($lease, $request)) {
            return null;
        }

        $invoiceMonth = $invoice->period->format('Y-m');
        $moveOutMonth = $request->requested_date->format('Y-m');
        if ($invoiceMonth !== $moveOutMonth) {
            return null;
        }

        $noticeDays = (int) ($lease->move_out_notice_days ?? 30);
        $reason = sprintf(
            'Cấn trừ tiền cọc vào tiền nhà tháng cuối (%s) do khách đã báo nghỉ đúng quy định trước %d ngày.',
            $invoiceMonth,
            $noticeDays,
        );

        return $this->applyOffsetToInvoice($lease->id, $invoice->id, null, 'last_month_offset', $reason, $actorId);
    }

    /**
     * Tự động trừ dần tiền cọc cho các hóa đơn quá hạn vượt ngưỡng overdue_offset_days.
     */
    public function processOverdueOffsetsForLeaseIds(array $leaseIds): int
    {
        if ($leaseIds === []) {
            return 0;
        }

        $leases = Lease::query()
            ->whereIn('id', $leaseIds)
            ->where('auto_offset_overdue', true)
            ->where('deposit_balance', '>', 0)
            ->get();

        $processedCount = 0;

        foreach ($leases as $lease) {
            $thresholdDays = max(1, (int) ($lease->overdue_offset_days ?? 10));
            $cutoffDate = today()->subDays($thresholdDays)->toDateString();

            $overdueInvoices = Invoice::query()
                ->where('lease_id', $lease->id)
                ->whereNull('paid_at')
                ->whereDate('due_on', '<=', $cutoffDate)
                ->orderBy('due_on')
                ->get();

            foreach ($overdueInvoices as $invoice) {
                $lease->refresh();
                if ((int) $lease->deposit_balance <= 0) {
                    break;
                }

                $gross = (int) $invoice->rent + (int) $invoice->electricity_cost + (int) $invoice->water_cost + (int) $invoice->service_cost;
                if ($gross - (int) $invoice->deposit_offset_amount <= 0) {
                    continue;
                }

                $reason = sprintf(
                    'Tự động cấn trừ tiền cọc cho phiếu thu kỳ %s do trễ hạn thanh toán quá %d ngày (hạn đóng %s).',
                    $invoice->period->format('Y-m'),
                    $thresholdDays,
                    $invoice->due_on->format('d/m/Y'),
                );

                $this->applyOffsetToInvoice($lease->id, $invoice->id, null, 'overdue_auto_offset', $reason, null);
                $processedCount++;
            }
        }

        return $processedCount;
    }

    /** Chạy kiểm tra tự động cấn trừ cọc quá hạn cho toàn bộ hợp đồng của một chủ trọ. */
    public function processOverdueOffsetsForOwner(int $ownerId): int
    {
        $leaseIds = Lease::query()
            ->whereHas('room', fn ($query) => $query->where('owner_id', $ownerId))
            ->where('auto_offset_overdue', true)
            ->where('deposit_balance', '>', 0)
            ->pluck('id')
            ->all();

        return $this->processOverdueOffsetsForLeaseIds($leaseIds);
    }
}
