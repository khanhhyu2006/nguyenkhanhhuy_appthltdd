<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Admin actions for invoice records. */
class InvoiceController extends Controller
{
    public function invoice(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'lease_id' => 'required|integer',
            'period' => 'required|date_format:Y-m',
            'due_on' => 'required|date_format:Y-m-d',
            'electricity' => 'required|integer|min:0|max:1000000',
            'water' => 'required|integer|min:0|max:1000000',
            'service_cost' => 'required|integer|min:0|max:1000000000',
        ]);
        DB::transaction(function () use ($request, $data): void {
            $lease = DB::table('rental_leases')->join('rental_rooms', 'rental_rooms.id', '=', 'rental_leases.room_id')
                ->where('rental_rooms.owner_id', $request->user()->id)->where('rental_leases.id', $data['lease_id'])
                ->select('rental_leases.*', 'rental_rooms.rent', 'rental_rooms.electricity_rate', 'rental_rooms.water_rate')
                ->lockForUpdate()->first();
            abort_unless($lease, 404);
            if ($data['period'] < substr($lease->starts_on, 0, 7) || $data['period'] > substr($lease->ends_on, 0, 7)) {
                throw ValidationException::withMessages(['period' => 'Tháng lập phiếu phải nằm trong thời gian thuê.']);
            }
            $data['period'] .= '-01';
            if (DB::table('rental_invoices')->where('lease_id', $lease->id)->where('period', $data['period'])->exists()) {
                throw ValidationException::withMessages(['period' => 'Hợp đồng đã có phiếu thu tháng này.']);
            }
            DB::table('rental_invoices')->insert($data + [
                'rent' => $lease->rent,
                'electricity_cost' => $data['electricity'] * $lease->electricity_rate,
                'water_cost' => $data['water'] * $lease->water_rate,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return $request->expectsJson() ? response()->json(['message' => 'Đã lập phiếu thu.']) : back()->with('status', 'Đã lập phiếu thu.');
    }

    public function paid(Request $request, int $invoice): JsonResponse|RedirectResponse
    {
        $leases = DB::table('rental_leases')->join('rental_rooms', 'rental_rooms.id', '=', 'rental_leases.room_id')
            ->where('rental_rooms.owner_id', $request->user()->id)->select('rental_leases.id');
        $row = DB::table('rental_invoices')->where('id', $invoice)->whereIn('lease_id', $leases);
        abort_unless($row->exists(), 404);
        $row->whereNull('paid_at')->update(['paid_at' => now(), 'updated_at' => now()]);

        return $request->expectsJson() ? response()->json(['message' => 'Đã ghi nhận thanh toán.']) : back()->with('status', 'Đã ghi nhận thanh toán.');
    }
}
