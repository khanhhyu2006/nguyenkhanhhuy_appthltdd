<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BatchInvoiceRequest;
use App\Http\Requests\Admin\CreateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Services\AuditLogger;
use App\Services\DepositLedgerService;
use App\Services\ExpoPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Xử lý lập phiếu thu và cập nhật trạng thái thu tiền của hợp đồng. */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly DepositLedgerService $depositLedger,
        private readonly AuditLogger $audit,
        private readonly ExpoPushService $push,
    ) {}

    /** Hiển thị bảng chốt chỉ số điện nước hàng loạt theo dãy trọ và kỳ hóa đơn. */
    public function batchForm(Request $request): View
    {
        $rawPeriod = (string) $request->query('period', '');
        $period = preg_match('/^\d{4}-\d{2}$/', $rawPeriod) ? $rawPeriod : today()->format('Y-m');
        $building = trim((string) $request->query('building', ''));

        $periodStart = Carbon::createFromFormat('Y-m-d', $period.'-01');
        $periodEnd = $periodStart->copy()->endOfMonth();

        $buildings = Room::query()
            ->where('owner_id', $request->user()->id)
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        $leases = Lease::query()
            ->with('room')
            ->whereHas('room', function ($query) use ($request, $building): void {
                $query->where('owner_id', $request->user()->id);
                if ($building !== '') {
                    $query->where('building', $building);
                }
            })
            ->whereDate('starts_on', '<=', $periodEnd->toDateString())
            ->whereDate('ends_on', '>=', $periodStart->toDateString())
            ->get()
            ->sortBy(fn (Lease $lease): string => $lease->room->building.'|'.$lease->room->code)
            ->values();

        $leaseIds = $leases->pluck('id');
        $existingByLease = Invoice::query()
            ->whereIn('lease_id', $leaseIds)
            ->whereDate('period', $periodStart->toDateString())
            ->get()
            ->keyBy('lease_id');

        $previousByLease = Invoice::query()
            ->whereIn('lease_id', $leaseIds)
            ->whereDate('period', '<', $periodStart->toDateString())
            ->orderByDesc('period')
            ->orderByDesc('id')
            ->get()
            ->unique('lease_id')
            ->keyBy('lease_id');

        $tenthOfMonth = $periodStart->copy()->day(10)->toDateString();
        $dueOn = $tenthOfMonth >= today()->toDateString() ? $tenthOfMonth : today()->addDays(5)->toDateString();

        return view('admin.invoices.batch', compact(
            'period',
            'building',
            'buildings',
            'leases',
            'existingByLease',
            'previousByLease',
            'dueOn',
        ));
    }

    /** Phát hành hàng loạt phiếu thu tháng cho các phòng đã chọn và tự động cấn trừ cọc nếu đủ điều kiện. */
    public function storeBatch(BatchInvoiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $selectedRows = array_values(array_filter(
            $data['rows'],
            fn (array $row): bool => ! empty($row['selected']),
        ));

        if ($selectedRows === []) {
            throw ValidationException::withMessages([
                'rows' => 'Vui lòng chọn ít nhất một phòng để phát hành phiếu thu.',
            ]);
        }

        $period = $data['period'];
        $periodDate = $period.'-01';

        $result = DB::transaction(function () use ($request, $data, $selectedRows, $period, $periodDate): array {
            $created = 0;
            $skipped = 0;
            $totalNet = 0;
            $offsetCount = 0;
            $offsetTotal = 0;
            $pushTargets = [];

            foreach ($selectedRows as $row) {
                $lease = Lease::query()->with('room')
                    ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
                    ->lockForUpdate()
                    ->find((int) $row['lease_id']);
                abort_unless($lease, 404);

                if ($period < $lease->starts_on->format('Y-m') || $period > $lease->ends_on->format('Y-m')) {
                    throw ValidationException::withMessages([
                        'period' => 'Tháng lập phiếu phải nằm trong thời gian thuê của phòng '.$lease->room->code.'.',
                    ]);
                }

                if (Invoice::query()->where('lease_id', $lease->id)->whereDate('period', $periodDate)->exists()) {
                    $skipped++;

                    continue;
                }

                $electricity = (int) ($row['electricity'] ?? 0);
                $water = (int) ($row['water'] ?? 0);
                $serviceCost = (int) ($row['service_cost'] ?? 0);
                $rent = (int) $lease->room->rent;
                $electricityCost = $electricity * (int) $lease->room->electricity_rate;
                $waterCost = $water * (int) $lease->room->water_rate;

                $createdInvoice = $lease->invoices()->create([
                    'period' => $periodDate,
                    'due_on' => $data['due_on'],
                    'electricity' => $electricity,
                    'water' => $water,
                    'rent' => $rent,
                    'electricity_cost' => $electricityCost,
                    'water_cost' => $waterCost,
                    'service_cost' => $serviceCost,
                    'deposit_offset_amount' => 0,
                ]);

                $offsetTx = $this->depositLedger->applyLastMonthOffsetIfEligible(
                    $lease,
                    $createdInvoice,
                    null,
                    $request->user()->id,
                );
                $offsetAmount = $offsetTx ? abs((int) $offsetTx->amount) : 0;
                $grossTotal = $rent + $electricityCost + $waterCost + $serviceCost;

                $created++;
                $netDue = max(0, $grossTotal - $offsetAmount);
                $totalNet += $netDue;
                $pushTargets[] = [
                    'lease' => $lease,
                    'invoice_id' => $createdInvoice->id,
                    'total' => $netDue,
                ];
                if ($offsetAmount > 0) {
                    $offsetCount++;
                    $offsetTotal += $offsetAmount;
                }
            }

            return compact('created', 'skipped', 'totalNet', 'offsetCount', 'offsetTotal', 'pushTargets');
        });

        foreach ($result['pushTargets'] as $target) {
            $lease = $target['lease'];
            $this->push->notifyLeaseTenants(
                $lease,
                'Hóa đơn tháng mới · '.$lease->room->code,
                sprintf('Kỳ %s đã phát hành. Tổng phải thanh toán: %s ₫.', $period, number_format($target['total'], 0, ',', '.')),
                ['route' => '/tai-chinh', 'type' => 'invoice_created', 'invoice_id' => $target['invoice_id']],
            );
        }
        unset($result['pushTargets']);

        $parts = [
            sprintf('Đã phát hành %d phiếu thu kỳ %s', $result['created'], $period),
            sprintf('Tổng phải thu: %s ₫', number_format($result['totalNet'], 0, ',', '.')),
        ];
        if ($result['offsetCount'] > 0) {
            $parts[] = sprintf(
                'Tự động cấn trừ cọc %d phòng (-%s ₫)',
                $result['offsetCount'],
                number_format($result['offsetTotal'], 0, ',', '.'),
            );
        }
        if ($result['skipped'] > 0) {
            $parts[] = sprintf('Bỏ qua %d phòng đã có phiếu thu kỳ này', $result['skipped']);
        }

        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'invoice.batch',
            'invoice',
            null,
            implode(' · ', $parts).'.',
            $result + ['period' => $period],
        );

        return redirect()
            ->route('rentals.section', ['section' => 'invoices'])
            ->with('status', implode(' · ', $parts).'.');
    }

    /** Hiển thị mẫu phiếu thu bản in / xuất PDF gọn sạch cho từng hóa đơn. */
    public function print(Request $request, int $invoice): View
    {
        $record = Invoice::query()
            ->with(['lease.room', 'paidBy'])
            ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);

        $grossTotal = (int) $record->rent + (int) $record->electricity_cost + (int) $record->water_cost + (int) $record->service_cost;
        $netTotal = max(0, $grossTotal - (int) ($record->deposit_offset_amount ?? 0));

        return view('admin.invoices.print', compact('record', 'grossTotal', 'netTotal'));
    }

    /** Tạo phiếu thu theo tháng, tự tính tiền điện/nước và tự động cấn trừ cọc tháng cuối nếu đủ điều kiện. */
    public function invoice(CreateInvoiceRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $summary = DB::transaction(function () use ($request, $data): array {
            $lease = Lease::query()->with('room')
                ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->lockForUpdate()->find($data['lease_id']);
            abort_unless($lease, 404);
            if ($data['period'] < $lease->starts_on->format('Y-m') || $data['period'] > $lease->ends_on->format('Y-m')) {
                throw ValidationException::withMessages(['period' => 'Tháng lập phiếu phải nằm trong thời gian thuê.']);
            }
            $data['period'] .= '-01';
            if (Invoice::query()->where('lease_id', $lease->id)->whereDate('period', $data['period'])->exists()) {
                throw ValidationException::withMessages(['period' => 'Hợp đồng đã có phiếu thu tháng này.']);
            }
            $rent = (int) $lease->room->rent;
            $electricityCost = (int) $data['electricity'] * (int) $lease->room->electricity_rate;
            $waterCost = (int) $data['water'] * (int) $lease->room->water_rate;
            $serviceCost = (int) $data['service_cost'];

            $createdInvoice = $lease->invoices()->create($data + [
                'rent' => $rent,
                'electricity_cost' => $electricityCost,
                'water_cost' => $waterCost,
                'deposit_offset_amount' => 0,
            ]);

            $offsetTx = $this->depositLedger->applyLastMonthOffsetIfEligible($lease, $createdInvoice, null, $request->user()->id);
            $offsetAmount = $offsetTx ? abs((int) $offsetTx->amount) : 0;
            $grossTotal = $rent + $electricityCost + $waterCost + $serviceCost;

            $this->audit->record(
                $request->user()->id,
                $request->user()->id,
                'invoice.create',
                'invoice',
                $createdInvoice->id,
                sprintf('Lập phiếu thu #%d kỳ %s cho %s · %s.', $createdInvoice->id, substr($data['period'], 0, 7), $lease->room->building, $lease->room->code),
            );

            return [
                'lease' => $lease,
                'invoice_id' => $createdInvoice->id,
                'period' => substr($data['period'], 0, 7),
                'rent' => $rent,
                'gross_total' => $grossTotal,
                'offset' => $offsetAmount,
                'total' => max(0, $grossTotal - $offsetAmount),
            ];
        });

        $this->push->notifyLeaseTenants(
            $summary['lease'],
            'Hóa đơn tháng mới · '.$summary['lease']->room->code,
            sprintf('Kỳ %s đã phát hành. Tổng phải thanh toán: %s ₫.', $summary['period'], number_format($summary['total'], 0, ',', '.')),
            ['route' => '/tai-chinh', 'type' => 'invoice_created', 'invoice_id' => $summary['invoice_id']],
        );

        $message = $summary['offset'] > 0
            ? sprintf(
                'Đã lập phiếu thu · Tự động cấn trừ %s ₫ tiền cọc tháng cuối · Còn phải thanh toán: %s ₫.',
                number_format($summary['offset'], 0, ',', '.'),
                number_format($summary['total'], 0, ',', '.'),
            )
            : sprintf(
                'Đã lập phiếu thu · Giá phòng %s ₫ + điện/nước/dịch vụ = Tổng %s ₫.',
                number_format($summary['rent'], 0, ',', '.'),
                number_format($summary['total'], 0, ',', '.'),
            );

        return $request->expectsJson() ? response()->json(['message' => $message]) : back()->with('status', $message);
    }

    /** Đánh dấu phiếu thu của phòng thuộc chủ trọ hiện tại là đã thanh toán. */
    public function paid(Request $request, int $invoice): JsonResponse|RedirectResponse
    {
        $row = Invoice::query()->with('lease.room')->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);
        if ($row->paid_at === null) {
            $row->paid_at = now();
            $row->payment_method = $row->payment_method ?: 'cash';
            $row->save();
            $this->audit->record(
                $request->user()->id,
                $request->user()->id,
                'invoice.paid',
                'invoice',
                $row->id,
                sprintf('Xác nhận đã nhận tiền phiếu #%d (%s).', $row->id, $row->payment_method),
            );
            $this->push->notifyLeaseTenants(
                $row->lease,
                'Đã xác nhận thanh toán · '.$row->lease->room->code,
                sprintf('Chủ trọ đã xác nhận nhận tiền phiếu kỳ %s.', $row->period->format('Y-m')),
                ['route' => '/tai-chinh', 'type' => 'invoice_paid', 'invoice_id' => $row->id],
            );
        }

        return $request->expectsJson() ? response()->json(['message' => 'Đã xác nhận nhận được tiền.']) : back()->with('status', 'Đã xác nhận nhận được tiền.');
    }

    /** Sửa phiếu chưa thu và tính lại tiền theo đơn giá hiện tại của phòng. */
    public function update(CreateInvoiceRequest $request, int $invoice): RedirectResponse
    {
        $data = $request->validated();
        $record = Invoice::query()->with('lease.room')
            ->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);
        if ($record->paid_at !== null) {
            return back()->withErrors(['invoice' => 'Phiếu đã thu tiền, không thể chỉnh sửa để giữ đúng lịch sử thu.']);
        }
        $lease = $record->lease;
        if ((int) $lease->id !== (int) $data['lease_id']) {
            $lease = Lease::query()->with('room')
                ->whereHas('room', fn ($query) => $query->where('owner_id', $request->user()->id))
                ->findOrFail($data['lease_id']);
        }
        if ($data['period'] < $lease->starts_on->format('Y-m') || $data['period'] > $lease->ends_on->format('Y-m')) {
            throw ValidationException::withMessages(['period' => 'Tháng lập phiếu phải nằm trong thời gian thuê.']);
        }
        $period = $data['period'].'-01';
        if (Invoice::query()->where('lease_id', $lease->id)->whereDate('period', $period)->where('id', '!=', $record->id)->exists()) {
            throw ValidationException::withMessages(['period' => 'Hợp đồng đã có phiếu thu tháng này.']);
        }
        $rent = (int) $lease->room->rent;
        $electricityCost = (int) $data['electricity'] * (int) $lease->room->electricity_rate;
        $waterCost = (int) $data['water'] * (int) $lease->room->water_rate;
        $total = $rent + $electricityCost + $waterCost + (int) $data['service_cost'];

        $record->fill($data + [
            'rent' => $rent,
            'electricity_cost' => $electricityCost,
            'water_cost' => $waterCost,
        ]);
        $record->lease_id = $lease->id;
        $record->period = $period;
        $record->payment_method = null;
        $record->payment_reference = null;
        $record->payment_note = null;
        $record->paid_by_user_id = null;
        $record->save();

        $message = sprintf(
            'Đã cập nhật phiếu thu · Giá phòng %s ₫ + điện/nước/dịch vụ = Tổng %s ₫.',
            number_format($rent, 0, ',', '.'),
            number_format($total, 0, ',', '.'),
        );

        return back()->with('status', $message);
    }

    /** Chỉ xóa phiếu chưa thu tiền. Phiếu đã thanh toán phải được giữ làm lịch sử. */
    public function destroy(Request $request, int $invoice): RedirectResponse
    {
        $record = Invoice::query()->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);
        if ($record->paid_at !== null) {
            return back()->withErrors(['invoice' => 'Không thể xóa phiếu đã thu tiền.']);
        }
        $invoiceId = $record->id;
        $record->delete();
        $this->audit->record(
            $request->user()->id,
            $request->user()->id,
            'invoice.delete',
            'invoice',
            $invoiceId,
            sprintf('Xóa phiếu thu chưa thanh toán #%d.', $invoiceId),
        );

        return redirect()->route('rentals.section', ['section' => 'invoices'])->with('status', 'Đã xóa phiếu thu chưa thanh toán.');
    }
}
