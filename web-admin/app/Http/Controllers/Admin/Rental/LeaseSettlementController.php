<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Lease;
use App\Services\AuditLogger;
use App\Services\DepositLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Quy trình trả phòng & thanh lý hợp đồng (Check-out Settlement) đối chiếu thẳng với Sổ tiền cọc. */
class LeaseSettlementController extends Controller
{
    public function __construct(
        private readonly DepositLedgerService $depositLedger,
        private readonly AuditLogger $audit,
    ) {}

    /** Hiển thị màn hình quyết toán trả phòng, đối chiếu hóa đơn nợ, điện nước chốt cuối và bàn giao nội thất. */
    public function show(Request $request, int $lease): View
    {
        $record = Lease::query()
            ->with(['room.assets', 'invoices', 'tenantUser', 'depositTransactions'])
            ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($lease);

        $unpaidInvoices = $record->invoices->whereNull('paid_at')->values();
        $unpaidTotal = $unpaidInvoices->sum(fn (Invoice $inv): int => max(
            0,
            (int) $inv->rent + (int) $inv->electricity_cost + (int) $inv->water_cost + (int) $inv->service_cost - (int) ($inv->deposit_offset_amount ?? 0),
        ));

        return view('admin.leases.checkout', compact('record', 'unpaidInvoices', 'unpaidTotal'));
    }

    /** Chốt công nợ cuối kỳ, khấu trừ/hoàn trả tiền cọc, đánh dấu thanh lý và tùy chọn khóa tài khoản thuê. */
    public function store(Request $request, int $lease): RedirectResponse
    {
        $data = $request->validate([
            'checkout_date' => ['required', 'date_format:Y-m-d'],
            'final_electricity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'final_water' => ['required', 'integer', 'min:0', 'max:1000000'],
            'cleaning_fee' => ['required', 'integer', 'min:0', 'max:100000000'],
            'damage_fee' => ['required', 'integer', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:500'],
            'deactivate_account' => ['nullable', 'boolean'],
        ], [], [
            'checkout_date' => 'ngày trả phòng',
            'final_electricity' => 'chỉ số điện chốt cuối',
            'final_water' => 'chỉ số nước chốt cuối',
            'cleaning_fee' => 'phí vệ sinh',
            'damage_fee' => 'phí hư hại tài sản',
            'note' => 'ghi chú bàn giao',
        ]);

        $ownerId = $request->user()->id;

        $summary = DB::transaction(function () use ($ownerId, $lease, $data): array {
            $record = Lease::query()
                ->with(['room', 'invoices', 'tenantUser'])
                ->whereHas('room', fn ($query) => $query->where('owner_id', $ownerId))
                ->lockForUpdate()
                ->findOrFail($lease);

            if ($record->settled_at !== null) {
                throw ValidationException::withMessages(['lease' => 'Hợp đồng này đã được quyết toán trả phòng trước đó.']);
            }

            $unpaidInvoices = $record->invoices->whereNull('paid_at');
            $unpaidTotal = $unpaidInvoices->sum(fn (Invoice $inv): int => max(
                0,
                (int) $inv->rent + (int) $inv->electricity_cost + (int) $inv->water_cost + (int) $inv->service_cost - (int) ($inv->deposit_offset_amount ?? 0),
            ));

            $electricityCost = (int) $data['final_electricity'] * (int) $record->room->electricity_rate;
            $waterCost = (int) $data['final_water'] * (int) $record->room->water_rate;
            $cleaningFee = (int) $data['cleaning_fee'];
            $damageFee = (int) $data['damage_fee'];

            $extraCharges = $electricityCost + $waterCost + $cleaningFee + $damageFee;
            $totalDeductions = $unpaidTotal + $extraCharges;
            $depositBefore = (int) $record->deposit_balance;

            $deductedFromDeposit = min($depositBefore, $totalDeductions);
            $refundToTenant = max(0, $depositBefore - $totalDeductions);
            $tenantOwes = max(0, $totalDeductions - $depositBefore);

            $reasonNote = trim((string) ($data['note'] ?? ''));

            if ($deductedFromDeposit > 0) {
                $this->depositLedger->recordAdjustment(
                    $record->id,
                    'deduction',
                    $deductedFromDeposit,
                    sprintf(
                        'Quyết toán trả phòng ngày %s (nợ hóa đơn %s ₫ + điện/nước/vệ sinh/hư hại %s ₫)%s.',
                        $data['checkout_date'],
                        number_format($unpaidTotal, 0, ',', '.'),
                        number_format($extraCharges, 0, ',', '.'),
                        $reasonNote !== '' ? ' · '.$reasonNote : '',
                    ),
                    $ownerId,
                );
            }

            if ($refundToTenant > 0) {
                $this->depositLedger->recordAdjustment(
                    $record->id,
                    'refund',
                    $refundToTenant,
                    sprintf(
                        'Hoàn trả tiền cọc còn lại khi thanh lý hợp đồng ngày %s%s.',
                        $data['checkout_date'],
                        $reasonNote !== '' ? ' · '.$reasonNote : '',
                    ),
                    $ownerId,
                );
            }

            $record->refresh();
            $checkoutDate = $data['checkout_date'];
            if ($record->starts_on->toDateString() <= $checkoutDate && $record->ends_on->toDateString() > $checkoutDate) {
                $record->ends_on = $checkoutDate;
            }

            $summaryPayload = [
                'checkout_date' => $checkoutDate,
                'final_electricity' => (int) $data['final_electricity'],
                'final_water' => (int) $data['final_water'],
                'electricity_cost' => $electricityCost,
                'water_cost' => $waterCost,
                'cleaning_fee' => $cleaningFee,
                'damage_fee' => $damageFee,
                'unpaid_invoices_total' => $unpaidTotal,
                'deposit_before' => $depositBefore,
                'deducted_from_deposit' => $deductedFromDeposit,
                'refund_to_tenant' => $refundToTenant,
                'tenant_owes' => $tenantOwes,
                'note' => $reasonNote,
            ];

            $record->settled_at = now();
            $record->settlement_summary = $summaryPayload;
            $record->save();

            $accountDeactivated = false;
            if (! empty($data['deactivate_account']) && $record->tenantUser && $record->tenantUser->role === 'user') {
                $hasOtherActiveLease = Lease::query()
                    ->where('id', '!=', $record->id)
                    ->whereNull('settled_at')
                    ->accessibleToTenant($record->tenantUser->id)
                    ->whereDate('ends_on', '>=', today()->toDateString())
                    ->exists();

                if (! $hasOtherActiveLease) {
                    $record->tenantUser->is_active = false;
                    $record->tenantUser->save();
                    $record->tenantUser->tokens()->delete();
                    $accountDeactivated = true;
                }
            }

            $this->audit->record(
                $ownerId,
                $ownerId,
                'lease.checkout',
                'lease',
                $record->id,
                sprintf(
                    'Quyết toán trả phòng %s · %s (%s): hoàn cọc %s ₫, thu thêm %s ₫%s.',
                    $record->room->building,
                    $record->room->code,
                    $record->tenant,
                    number_format($refundToTenant, 0, ',', '.'),
                    number_format($tenantOwes, 0, ',', '.'),
                    $accountDeactivated ? ', đã khóa tài khoản thuê' : '',
                ),
                $summaryPayload + ['account_deactivated' => $accountDeactivated],
            );

            return $summaryPayload + ['account_deactivated' => $accountDeactivated];
        });

        $message = sprintf(
            'Đã quyết toán trả phòng · Khấu trừ từ cọc: %s ₫ · Hoàn trả khách: %s ₫ · Khách cần đóng thêm: %s ₫%s.',
            number_format($summary['deducted_from_deposit'], 0, ',', '.'),
            number_format($summary['refund_to_tenant'], 0, ',', '.'),
            number_format($summary['tenant_owes'], 0, ',', '.'),
            $summary['account_deactivated'] ? ' · Đã khóa tài khoản app của khách' : '',
        );

        return redirect()
            ->route('rentals.record.show', ['type' => 'lease', 'record' => $lease])
            ->with('status', $message);
    }
}
