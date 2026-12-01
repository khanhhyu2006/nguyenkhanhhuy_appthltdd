<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrandSetting;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BrandSettingsController extends Controller
{
    // Hiển thị trang chỉnh sửa cài đặt thương hiệu
    public function edit()
    {
        return view('admin.operations.branding');
    }

    // Cập nhật cài đặt thương hiệu
    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'tagline' => 'nullable|string|max:150',
            'accent' => ['required', 'regex:/^#[0-9a-f]{6}$/iD'],
            'support_email' => 'nullable|email|max:191',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'remove_logo' => 'sometimes|boolean',
        ]);

        // Kiểm tra nếu người dùng vừa tải lên logo mới vừa chọn xóa logo hiện tại
        if ($request->hasFile('logo') && $request->boolean('remove_logo')) {
            throw ValidationException::withMessages(['logo' => 'Chọn ảnh mới hoặc bỏ logo hiện tại.']);
        }

        $uploaded = null;
        // Nếu người dùng tải lên logo mới, lưu nó vào thư mục public/logos và tạo tên tệp duy nhất
        if ($file = $request->file('logo')) {
            $filename = 'brand-'.Str::uuid().'.'.$file->guessExtension();
            $file->move(public_path('logos'), $filename);
            $uploaded = 'logos/'.$filename;
        }

        // Cập nhật cài đặt thương hiệu trong một giao dịch cơ sở dữ liệu để đảm bảo tính nhất quán
        try {
            $previous = DB::transaction(function () use ($request, $data, $uploaded): ?string {
                $setting = BrandSetting::whereKey(1)->lockForUpdate()->first() ?? new BrandSetting();
                $previous = $setting->logo_path;
                $setting->forceFill([
                    'id' => 1,
                    'name' => $data['name'],
                    'tagline' => $data['tagline'] ?? null,
                    'accent' => $data['accent'],
                    'support_email' => $data['support_email'] ?? null,
                    'logo_path' => $request->boolean('remove_logo') ? null : ($uploaded ?? $previous),
                ])->save();
                AuditTrail::record($request->user(), 'Cập nhật nhận diện thương hiệu', 'Cấu hình website');

                return $previous !== $setting->logo_path ? $previous : null;
            }, 3);
        } catch (\Throwable $exception) {
            if ($uploaded) File::delete(public_path($uploaded));
            throw $exception;
        }

        // Nếu logo cũ tồn tại và không còn được sử dụng, xóa nó khỏi thư mục public/logos
        if ($previous && preg_match('~^logos/brand-[a-f0-9-]{36}\.(?:png|jpe?g|webp)$~D', $previous)) {
            File::delete(public_path($previous));
        }

        app()->forgetInstance(BrandSetting::class);

        return redirect()->route('settings.branding')->with('status', 'Đã lưu nhận diện thương hiệu.');
    }
}
