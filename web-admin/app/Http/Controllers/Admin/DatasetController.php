<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DatasetController extends Controller
{
    // Tải bảng dữ liệu theo mục quản trị đã chọn.
    public function index(Request $request, string $section)
    {

        $config = config('admin-data.'.$section);
        $query = $request->validate([
            'q' => 'nullable|string|max:160',
            'filter' => ['nullable', 'string', Rule::in(array_keys($config['filter'][1]))],
        ]);
        $search = $query['q'] ?? '';
        $filter = $query['filter'] ?? '';
        $builder = DB::table($config['table'].' as r');
        foreach ($config['joins'] ?? [] as [$table, $foreignKey, $localKey]) {
            $builder->leftJoin($table, $foreignKey, '=', $localKey);
        }
        // Nếu cấu hình yêu cầu loại trừ các bản ghi đã xóa, thêm điều kiện vào truy vấn.
        if ($config['exclude_deleted'] ?? false) $builder->whereNull('r.deleted_at');
        if ($filter !== '') $builder->where($config['filter'][0], $filter);
        if ($search !== '') {
            $builder->where(function ($query) use ($config, $search) {
                foreach ($config['search'] as $column) {
                    $query->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }
        $builder->select('r.id');
        // Nếu mục là subscriptions, thêm cột logo_url vào truy vấn.
        if ($section === 'subscriptions') {
            $builder->addSelect('t.logo_url');
        }
        foreach ($config['columns'] as $alias => [, $column]) {
            $builder->addSelect($column.' as '.$alias);
        }
        $rows = $builder->orderByDesc('r.id')->paginate(20)->withQueryString();

        return view('admin.datasets.index', compact('section', 'config', 'search', 'filter', 'rows'));
    }
}
