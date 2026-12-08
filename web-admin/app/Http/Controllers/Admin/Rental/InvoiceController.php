<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Lease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Xử lý lập phiếu thu và cập nhật trạng thái thu tiền của hợp đồng. */
class InvoiceController extends Controller
{
    /** Tạo phiếu thu theo tháng, tự tính tiền điện/nước từ chỉ số và đơn giá phòng. */
    public function invoice(CreateInvoiceRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $data): void {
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
            $lease->invoices()->create($data + [
                'rent' => $lease->room->rent,
                'electricity_cost' => $data['electricity'] * $lease->room->electricity_rate,
                'water_cost' => $data['water'] * $lease->room->water_rate,
            ]);
        });

        return $request->expectsJson() ? response()->json(['message' => 'Đã lập phiếu thu.']) : back()->with('status', 'Đã lập phiếu thu.');
    }

    /** Đánh dấu phiếu thu của phòng thuộc chủ trọ hiện tại là đã thanh toán. */
    public function paid(Request $request, int $invoice): JsonResponse|RedirectResponse
    {
        $row = Invoice::query()->whereHas('lease.room', fn ($query) => $query->where('owner_id', $request->user()->id))
            ->findOrFail($invoice);
        if ($row->paid_at === null) {
            $row->paid_at = now();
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
        $record->fill($data + [
            'rent' => $lease->room->rent,
            'electricity_cost' => $data['electricity'] * $lease->room->electricity_rate,
            'water_cost' => $data['water'] * $lease->room->water_rate,
        ]);
        $record->lease_id = $lease->id;
        $record->period = $period;
        $record->save();

        return back()->with('status', 'Đã cập nhật phiếu thu.');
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
