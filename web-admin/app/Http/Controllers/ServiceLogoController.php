<?php

namespace App\Http\Controllers;

use App\Models\ServiceTemplate;
use App\Support\ServiceLogo;
use Illuminate\Http\JsonResponse;

class ServiceLogoController extends Controller
{
    // Trả dữ liệu kho mẫu để ứng dụng đọc qua API JSON.
    public function templates(): JsonResponse
    {
        $rows = ServiceTemplate::where('is_active', true)->orderBy('sort_order')->orderBy('id')
            ->get(['name', 'slug', 'logo_url', 'brand_color', 'plans_json', 'official_cancel_url', 'cancel_instructions', 'perks'])
            ->map(function ($row) {
                $row->logo_url = ServiceLogo::source($row->logo_url);
                $row->plans_json = json_decode($row->plans_json ?? '[]', true) ?: [];
                return $row;
            });
        return response()->json(['data' => $rows]);
    }

    // Trả danh sách logo dịch vụ qua API JSON.
    public function index(): JsonResponse
    {
        $services = ServiceTemplate::query()->where('is_active', true)->whereNotNull('logo_url')
            ->orderBy('id')->get(['name', 'slug', 'logo_url'])
            ->map(fn (ServiceTemplate $template) => [
                'name' => $template->name,
                'slug' => $template->slug,
                'logo_url' => ServiceLogo::source($template->logo_url),
            ])
            ->filter(fn (array $service) => $service['logo_url'] !== null)->values();

        return response()->json(['data' => $services])->header('Cache-Control', 'no-cache');
    }
}
