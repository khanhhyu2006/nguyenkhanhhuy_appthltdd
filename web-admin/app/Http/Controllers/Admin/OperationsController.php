<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAudit;
use App\Models\AdminNotice;
use App\Models\NotificationTemplate;
use App\Models\SavingTip;
use App\Models\ServiceTemplate;
use App\Models\Subscription;
use App\Models\SupportCase;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperationsController extends Controller
{
    // Tải trang Vận hành, gồm các mẫu thông báo và 15 cảnh báo gần nhất.
    public function index()
    {
        $audits = AdminAudit::latest('id')->paginate(20);
        $notices = AdminNotice::latest('id')->limit(15)->get();
        $cases = SupportCase::whereNull('closed_at')->latest('id')->limit(15)->get();
        $templates = ServiceTemplate::orderBy('name')->get(['id', 'name']);
        $tips = SavingTip::orderByDesc('id')->get();
        $messages = NotificationTemplate::pluck('body', 'kind');
        $renewals = Subscription::with('owner:id,full_name')->whereNull('deleted_at')->where('status', 'active')
            ->whereBetween('next_billing_date', [today()->toDateString(), today()->addDays(7)->toDateString()])
            ->orderBy('next_billing_date')->limit(20)->get();
        $known = $templates->pluck('name')->map(fn ($name) => mb_strtolower(trim($name)))->all();
        $candidates = Subscription::whereNull('deleted_at')->whereNull('template_id')
            ->selectRaw('MIN(service_name) as service_name, COUNT(*) as total')
            ->groupByRaw('LOWER(TRIM(service_name))')->orderByDesc('total')->limit(30)->get()
            ->reject(fn ($row) => in_array(mb_strtolower(trim($row->service_name)), $known, true));

        return view('admin.operations.index', compact('audits', 'notices', 'cases', 'templates', 'tips', 'messages', 'renewals', 'candidates'));
    }

    // Tạo cảnh báo tăng giá cho khách còn theo dõi dịch vụ đã chọn.
    public function alert(Request $request)
    {
        $data = $request->validate(['template_id' => 'required|integer|exists:service_templates,id', 'plan_name' => 'nullable|string|max:255', 'title' => 'required|string|max:120', 'body' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($request, $data): void {
            $owners = Subscription::whereNull('subscriptions.deleted_at')->where('subscriptions.status', 'active')
                ->join('users', 'users.id', '=', 'subscriptions.user_id')->where('users.is_active', true)
                ->where('subscriptions.template_id', $data['template_id'])
                ->when(isset($data['plan_name']), fn ($query) => $query->whereRaw(
                    'LOWER(TRIM(subscriptions.plan_name)) = ?', [mb_strtolower(trim($data['plan_name']))]
                ))
                ->select('subscriptions.user_id')->distinct()->pluck('user_id');
            if ($owners->isEmpty()) throw ValidationException::withMessages(['template_id' => 'Dịch vụ hoặc gói cước này chưa có người nhận phù hợp.']);
            $template = ServiceTemplate::findOrFail($data['template_id']);
            // Khi ô nội dung để trống, dùng mẫu tăng giá đã lưu và điền tên dịch vụ.
            $pattern = $data['body'] ?? NotificationTemplate::where('kind', 'price')->value('body') ?? 'Kiểm tra mức giá mới của {service_name}.';
            $serviceName = isset($data['plan_name']) ? $template->name.' · '.$data['plan_name'] : $template->name;
            $body = strtr($pattern, ['{service_name}' => $serviceName]);
            $now = now();
            // Ghi một bản cảnh báo vào admin_notices cho từng khách phù hợp.
            foreach ($owners->chunk(100) as $chunk) {
                AdminNotice::insert($chunk->map(fn ($id) => [
                    'user_id' => $id, 'actor_id' => $request->user()->id, 'kind' => 'price', 'title' => $data['title'],
                    'body' => $body, 'created_at' => $now, 'updated_at' => $now,
                ])->all());
            }
            AuditTrail::record($request->user(), 'Tạo cảnh báo tăng giá', 'Mẫu #'.$data['template_id']);
        });

        return back()->with('status', 'Đã lưu cảnh báo cho người dùng phù hợp.');
    }

    // Lưu nội dung và trạng thái xuất bản của mẹo tiết kiệm.
    public function saveTip(Request $request, ?SavingTip $tip = null)
    {
        $data = $request->validate(['title' => 'required|string|max:120', 'body' => 'required|string|max:750',
            'placement' => ['required', Rule::in(['dashboard', 'analytics', 'both'])]]);
        DB::transaction(function () use ($request, $tip, $data): void {
            $record = $tip ?? new SavingTip();
            $record->forceFill($data + ['published' => $request->boolean('published')])->save();
            AuditTrail::record($request->user(), 'Lưu mẹo tiết kiệm', '#'.$record->id);
        });

        return back()->with('status', 'Đã lưu mẹo tiết kiệm.');
    }

    // Xử lý nút Lưu mẫu: kiểm tra biến và cập nhật câu chữ theo loại thông báo.
    public function messages(Request $request)
    {
        $data = $request->validate(['renewal' => 'required|string|max:500', 'trial' => 'required|string|max:500', 'price' => 'sometimes|required|string|max:500', 'split' => 'sometimes|required|string|max:500']);
        foreach ($data as $kind => $body) {
            preg_match_all('/\{([^{}]+)\}/', $body, $tokens);
            if (array_diff($tokens[1], ['service_name', 'amount', 'days_left'])) {
                throw ValidationException::withMessages([$kind => 'Có biến thông báo không được hỗ trợ.']);
            }
        }
        // Lưu các mẫu thông báo trong một giao dịch cơ sở dữ liệu để đảm bảo tính nhất quán.
        DB::transaction(function () use ($request, $data): void {
            foreach ($data as $kind => $body) {
                NotificationTemplate::unguarded(fn () => NotificationTemplate::updateOrCreate(['kind' => $kind], ['body' => $body]));
            }
            AuditTrail::record($request->user(), 'Lưu mẫu thông báo', 'Gia hạn và dùng thử');
        });

        return back()->with('status', 'Đã lưu mẫu thông báo.');
    }

    // Xuất danh mục, mẫu dịch vụ và tỷ giá ra JSON.
    public function export()
    {
        $tables = [];
        foreach (['categories', 'service_templates', 'exchange_rates'] as $table) {
            $tables[$table] = DB::table($table)->orderBy('id')->get();
        }

        return response()->json(['version' => 1, 'tables' => $tables])
            ->header('Content-Disposition', 'attachment; filename="billtrack-config.json"');
    }

    // Đọc bản sao JSON và khôi phục dữ liệu cấu hình.
    public function import(Request $request)
    {
        $request->validate(['backup' => 'required|file|max:2048']);
        $backup = json_decode($request->file('backup')->get(), true);
        if (!is_array($backup) || ($backup['version'] ?? null) !== 1) {
            throw ValidationException::withMessages(['backup' => 'Chọn tệp sao lưu BillTrack phiên bản 1.']);
        }
        $sets = [];
        // Kiểm tra từng bảng dữ liệu trong bản sao lưu, xác thực và chuẩn bị dữ liệu để chèn hoặc cập nhật.
        foreach (['categories', 'templates', 'rates'] as $section) {
            $config = config('admin.'.$section);
            $table = $config['table'];
            $input = $backup['tables'][$table] ?? null;
            if (!is_array($input) || !array_is_list($input) || count($input) > 1000) {
                throw ValidationException::withMessages(['backup' => 'Danh sách bản ghi không hợp lệ: '.$table]);
            }
            $rules = $config['rules'];
            if ($section === 'templates') $rules['category_id'] = 'required|integer|min:1';
            if ($section === 'rates') $rules['fetched_at'] = 'required|date';
            $rules['id'] = 'required|integer|min:1';
            $ids = [];
            // Kiểm tra từng bản ghi, xác thực và chuẩn bị dữ liệu để chèn hoặc cập nhật.
            foreach ($input as $row) {
                if (!is_array($row)) throw ValidationException::withMessages(['backup' => 'Có bản ghi không hợp lệ.']);
                $valid = validator($row, $rules)->validate();
                if (isset($ids[$valid['id']])) throw ValidationException::withMessages(['backup' => 'Có mã bản ghi trùng nhau.']);
                $ids[$valid['id']] = true;
                $valid['updated_at'] = now();
                $sets[$table][] = $valid;
            }
        }
        try {
            // Thực hiện chèn hoặc cập nhật dữ liệu trong một giao dịch cơ sở dữ liệu để đảm bảo tính nhất quán.
            DB::transaction(function () use ($request, $sets): void {
                foreach ($sets as $table => $rows) {
                    foreach ($rows as $row) {
                        DB::table($table)->updateOrInsert(['id' => $row['id']], Arr::except($row, 'id'));
                    }
                }
                AuditTrail::record($request->user(), 'Nhập cấu hình JSON', 'Kho mẫu, danh mục và tỷ giá');
            });
        } catch (\Illuminate\Database\QueryException) {
            throw ValidationException::withMessages(['backup' => 'Cấu hình xung đột với danh mục hoặc mã đang có.']);
        }

        return back()->with('status', 'Đã nhập và cập nhật cấu hình theo mã bản ghi.');
    }
}
