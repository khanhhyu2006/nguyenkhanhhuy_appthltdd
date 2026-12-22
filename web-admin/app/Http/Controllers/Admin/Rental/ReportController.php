<?php

namespace App\Http\Controllers\Admin\Rental;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Xuất báo cáo hóa đơn và công nợ dạng CSV (hỗ trợ mở trực tiếp trong Excel). */
class ReportController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** Hiển thị trang lọc và xuất báo cáo CSV riêng khỏi trang Tổng quan. */
    public function index(Request $request): View
    {
        $buildings = Room::query()
            ->where('owner_id', $request->user()->id)
            ->distinct()
            ->orderBy('building')
            ->pluck('building');

        return view('admin.reports.index', compact('buildings'));
    }

    /** Xuất danh sách phiếu thu thuộc quyền chủ trọ kèm bộ lọc kỳ tháng và dãy trọ. */
    public function invoicesCsv(Request $request): StreamedResponse
    {
        $ownerId = $request->user()->id;
        $rawPeriod = (string) $request->query('period', '');
        $period = preg_match('/^\d{4}-\d{2}$/', $rawPeriod) ? $rawPeriod : '';
        $building = trim((string) $request->query('building', ''));

        $rows = DB::table('rental_invoices as i')
            ->join('rental_leases as l', 'l.id', '=', 'i.lease_id')
            ->join('rental_rooms as r', 'r.id', '=', 'l.room_id')
            ->where('r.owner_id', $ownerId)
            ->when($period !== '', fn ($query) => $query->where('i.period', 'like', $period.'%'))
            ->when($building !== '', fn ($query) => $query->where('r.building', $building))
            ->orderByDesc('i.period')
            ->orderBy('r.building')
            ->orderBy('r.code')
            ->get([
                'i.id', 'i.period', 'i.due_on', 'i.rent', 'i.electricity', 'i.electricity_cost',
                'i.water', 'i.water_cost', 'i.service_cost', 'i.deposit_offset_amount',
                'i.paid_at', 'i.payment_method', 'i.payment_reference',
                'l.tenant', 'r.building', 'r.code',
            ]);

        $this->audit->record(
            $ownerId,
            $ownerId,
            'report.export_csv',
            'report',
            null,
            sprintf(
                'Xuất báo cáo CSV hóa đơn (%d dòng%s%s).',
                $rows->count(),
                $period !== '' ? ', kỳ '.$period : '',
                $building !== '' ? ', dãy '.$building : '',
            ),
            ['period' => $period ?: null, 'building' => $building ?: null, 'rows' => $rows->count()],
        );

        $filename = 'bao-cao-hoa-don'.($period !== '' ? '-'.$period : '').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Thêm UTF-8 BOM để Excel trên Windows hiển thị chuẩn tiếng Việt có dấu.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Mã phiếu', 'Kỳ', 'Dãy trọ', 'Phòng', 'Khách thuê',
                'Tiền phòng (đ)', 'Điện (kWh)', 'Tiền điện (đ)',
                'Nước (m3)', 'Tiền nước (đ)', 'Dịch vụ (đ)',
                'Cấn trừ cọc (đ)', 'Phải thu (đ)', 'Hạn thanh toán',
                'Trạng thái', 'Phương thức', 'Mã giao dịch', 'Ngày thu',
            ]);

            foreach ($rows as $row) {
                $gross = (int) $row->rent + (int) $row->electricity_cost + (int) $row->water_cost + (int) $row->service_cost;
                $offset = (int) ($row->deposit_offset_amount ?? 0);
                $net = max(0, $gross - $offset);

                fputcsv($handle, [
                    $row->id,
                    substr((string) $row->period, 0, 7),
                    $row->building,
                    $row->code,
                    $row->tenant,
                    (int) $row->rent,
                    (int) $row->electricity,
                    (int) $row->electricity_cost,
                    (int) $row->water,
                    (int) $row->water_cost,
                    (int) $row->service_cost,
                    $offset,
                    $net,
                    $row->due_on,
                    $row->paid_at ? 'Đã thu' : 'Chưa thu',
                    $row->payment_method ?: '',
                    $row->payment_reference ?: '',
                    $row->paid_at ?: '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
