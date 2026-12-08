<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Lease;
use App\Services\DepositLedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý lập phiếu thu và cập nhật trạng thái thu tiền của hợp đồng. */
class InvoiceController extends Controller
{
    public function __construct(private readonly DepositLedgerService $depositLedger) {}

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

            return [
                'rent' => $rent,
                'gross_total' => $grossTotal,
                'offset' => $offsetAmount,
                'total' => max(0, $grossTotal - $offsetAmount),
            ];
        });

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
        $row = Invoice::query()->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);
        if ($row->paid_at === null) {
            $row->paid_at = now();
            $row->payment_method = $row->payment_method ?: 'cash';
            $row->save();
        }

        return $request->expectsJson() ? response()->json(['message' => 'Đã ghi nhận thanh toán.']) : back()->with('status', 'Đã ghi nhận thanh toán.');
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
        $record->delete();

        return redirect()->route('rentals.section', ['section' => 'invoices'])->with('status', 'Đã xóa phiếu thu chưa thanh toán.');
    }
}
