<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCatalogRequest;
use App\Services\AuditTrail;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    // Tìm kiếm và phân trang dữ liệu danh mục đang chọn.
    public function index(Request $request, string $section)
    {
        $config = $this->config($section);
        $query = $request->validate(['q' => 'nullable|string|max:160', 'edit' => 'nullable|string|max:20']);
        $search = $query['q'] ?? '';
        $edit = $query['edit'] ?? null;
        // Nếu có tham số edit, chuyển hướng đến biểu mẫu tạo hoặc chỉnh sửa.
        if ($edit === 'new') {
            return redirect()->route('catalog.create', $section);
        }
        // Nếu edit là một số, chuyển hướng đến biểu mẫu chỉnh sửa bản ghi tương ứng.
        if ($edit !== null) {
            abort_unless(ctype_digit($edit), 404);
            return redirect()->route('catalog.edit', [$section, $edit]);
        }
        $table = DB::table($config['table']);
        $rows = $table->when($search !== '', fn ($builder) => $builder->where(array_key_first($config['columns']), 'like', '%'.$search.'%'))
            ->when(in_array($section, ['templates', 'categories'], true), fn ($builder) => $builder->orderBy('sort_order'))
            ->orderByDesc('id')->paginate(20)->appends(['q' => $search]);
        $categories = $section === 'templates' ? DB::table('categories')->orderBy('sort_order')->pluck('name', 'id') : collect();
        return view('admin.catalog.index', compact('section', 'config', 'search', 'rows', 'categories'));
    }

    // Mở biểu mẫu tạo bản ghi mới.
    public function create(string $section)
    {
        return $this->form($section, null);
    }

    // Lấy dữ liệu chi tiết của mẫu dịch vụ hoặc danh mục.
    public function show(string $section, int $id)
    {
        $config = $this->config($section);
        $record = DB::table($config['table'])->find($id);
        abort_unless($record, 404);

        $category = $section === 'templates' ? DB::table('categories')->find($record->category_id) : null;
        $decoded = $section === 'templates' ? json_decode($record->plans_json ?? '[]', true) : [];
        $plans = is_array($decoded) ? array_filter($decoded, fn ($plan) => is_array($plan)
            && is_string($plan['name'] ?? null) && is_numeric($plan['amount'] ?? null)
            && is_string($plan['currency'] ?? null) && is_string($plan['cycle'] ?? null)) : [];
        $templates = $section === 'categories' ? DB::table('service_templates')->where('category_id', $id)
            ->orderBy('sort_order')->orderBy('name')->paginate(20) : null;

        return view('admin.catalog.show', compact('section', 'config', 'record', 'category', 'plans', 'templates'));
    }

    // Tải bản ghi hiện có vào biểu mẫu chỉnh sửa.
    public function edit(string $section, int $id)
    {
        $record = DB::table($this->config($section)['table'])->find($id);
        abort_unless($record, 404);

        return $this->form($section, $record);
    }

    // Chuẩn bị cấu hình và dữ liệu cho biểu mẫu dùng chung.
    private function form(string $section, ?object $record)
    {
        $config = $this->config($section);
        $categories = $section === 'templates' ? DB::table('categories')->orderBy('sort_order')->pluck('name', 'id') : collect();

        $suggestedName = $section === 'templates' && !$record ? request()->query('name', '') : '';
        $suggestedName = is_string($suggestedName) ? mb_substr($suggestedName, 0, 150) : '';

        return view('admin.catalog.form', compact('section', 'config', 'record', 'categories', 'suggestedName'));
    }

    // Lưu bản ghi sau khi dữ liệu qua kiểm tra.
    public function save(SaveCatalogRequest $request, string $section)
    {
        $config = $this->config($section);
        $table = $config['table'];
        $values = $request->validated();
        $id = $values['id'] ?? null;
        unset($values['id'], $values['logo_file']);
        if (array_key_exists('sort_order', $values) && $values['sort_order'] === null) unset($values['sort_order']);
        $uploaded = null;
        if ($file = $request->file('logo_file')) {
            $name = 'upload-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(32)).'.'.$file->guessExtension();
            $file->move(public_path('logos'), $name);
            $uploaded = $name;
            $values['logo_url'] = 'logos/'.$name;
        }
        if (isset($values['fetched_at'])) $values['fetched_at'] = str_replace('T', ' ', $values['fetched_at']).':00';
        $values['updated_at'] = now();
        try {
            DB::transaction(function () use ($request, $config, $table, $id, $values): void {
                if ($id) {
                    DB::table($table)->where('id', $id)->update($values);
                    $recordId = $id;
                } else {
                    if ($table !== 'exchange_rates') $values['created_at'] = now();
                    $recordId = DB::table($table)->insertGetId($values);
                }
                AuditTrail::record($request->user(), ($id ? 'Cập nhật ' : 'Thêm ').mb_strtolower($config['title']), '#'.$recordId);
            });
        } catch (QueryException $exception) {
            if ($uploaded) \Illuminate\Support\Facades\File::delete(public_path('logos/'.$uploaded));
            report($exception);
            return back()->withInput()->withErrors(['record' => 'Không thể lưu bản ghi. Kiểm tra dữ liệu và thử lại.']);
        }
        return redirect()->route('catalog', $section)->with('status', 'Đã lưu thay đổi.');
    }

    // Xóa bản ghi và ghi nhận thao tác quản trị.
    public function delete(Request $request, string $section, int $id)
    {
        try {
            $config = $this->config($section);
            DB::transaction(function () use ($request, $config, $id): void {
                if (DB::table($config['table'])->where('id', $id)->delete()) {
                    AuditTrail::record($request->user(), 'Xóa '.mb_strtolower($config['title']), '#'.$id);
                }
            });
        } catch (QueryException $exception) {
            report($exception);
            return back()->withErrors(['record' => 'Không thể xóa bản ghi. Bản ghi có thể đang được sử dụng.']);
        }
        return redirect()->route('catalog', $section)->with('status', 'Đã xóa bản ghi.');
    }

    // Tra cấu hình danh mục theo tên trên đường dẫn.
    private function config(string $section): array
    {
        return config('admin.'.$section);
    }
}
