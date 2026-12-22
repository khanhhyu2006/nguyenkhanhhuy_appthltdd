<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\SubmitResidenceProfileRequest;
use App\Models\Lease;
use App\Models\ResidentProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Tiếp nhận hồ sơ đăng ký tạm trú kèm ảnh CCCD mặt trước & mặt sau từ app. */
class TenantResidentProfileController extends Controller
{
    /** Lưu thông tin người thuê, ảnh CCCD (nếu có) và chuyển hồ sơ sang chờ chủ trọ xử lý. */
    public function store(SubmitResidenceProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $frontFile = $request->file('cccd_front_image');
        $backFile = $request->file('cccd_back_image');

        $storedPaths = [];
        $oldPathsToDelete = [];

        try {
            $profile = DB::transaction(function () use ($user, $data, $frontFile, $backFile, &$storedPaths, &$oldPathsToDelete): ResidentProfile {
                $lease = Lease::query()->with('room')->accessibleToTenant($user->id)
                    ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                    ->lockForUpdate()->find($data['lease_id']);
                abort_unless($lease, 404, 'Không tìm thấy hợp đồng đang hiệu lực của bạn.');

                $profile = ResidentProfile::query()->where('lease_id', $lease->id)
                    ->where('tenant_user_id', $user->id)->lockForUpdate()->first();

                // Ghép hồ sơ cũ do admin nhập nếu CCCD khớp để tránh tạo hai hồ sơ cho một người.
                if (! $profile) {
                    $profile = ResidentProfile::query()->where('lease_id', $lease->id)
                        ->whereNull('tenant_user_id')->where('cccd_number', $data['cccd_number'])
                        ->lockForUpdate()->first();
                }

                $profile ??= new ResidentProfile;
                $attributes = [
                    'owner_id' => $lease->room->owner_id,
                    'lease_id' => $lease->id,
                    'tenant_user_id' => $user->id,
                    'full_name' => trim($data['full_name']),
                    'date_of_birth' => $data['date_of_birth'],
                    'gender' => $data['gender'],
                    'role_type' => (int) $lease->tenant_user_id === (int) $user->id ? 'primary' : 'roommate',
                    'phone' => trim($data['phone']),
                    'permanent_address' => trim($data['permanent_address']),
                    'cccd_number' => trim($data['cccd_number']),
                    'cccd_issued_on' => $data['cccd_issued_on'],
                    'cccd_issued_place' => trim($data['cccd_issued_place']),
                    'residence_status' => 'pending',
                    'residence_expires_on' => $data['residence_expires_on'] ?? null,
                    'submitted_at' => now(),
                    'note' => 'Người thuê gửi hồ sơ từ ứng dụng, chờ chủ trọ kiểm tra và khai báo.',
                ];

                if ($frontFile instanceof UploadedFile) {
                    if ($profile->cccd_front_path) {
                        $oldPathsToDelete[] = $profile->cccd_front_path;
                    }
                    $saved = $this->storePrivateCccdImage($frontFile);
                    $storedPaths[] = $saved['path'];
                    $attributes['cccd_front_path'] = $saved['path'];
                    $attributes['cccd_front_token'] = $saved['token'];
                    $attributes['cccd_front_mime'] = $saved['mime'];
                }

                if ($backFile instanceof UploadedFile) {
                    if ($profile->cccd_back_path) {
                        $oldPathsToDelete[] = $profile->cccd_back_path;
                    }
                    $saved = $this->storePrivateCccdImage($backFile);
                    $storedPaths[] = $saved['path'];
                    $attributes['cccd_back_path'] = $saved['path'];
                    $attributes['cccd_back_token'] = $saved['token'];
                    $attributes['cccd_back_mime'] = $saved['mime'];
                }

                $profile->fill($attributes)->save();

                return $profile;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        foreach ($oldPathsToDelete as $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return response()->json([
            'message' => 'Đã gửi thông tin đăng ký tạm trú cho chủ trọ kiểm tra. Trạng thái hiện là chờ xử lý.',
            'profile' => [
                'id' => $profile->id,
                'lease_id' => $profile->lease_id,
                'residence_status' => $profile->residence_status,
                'submitted_at' => $profile->submitted_at?->toIso8601String(),
                'cccd_front_url' => $profile->cccd_front_token ? '/api/v1/resident-cccd/'.$profile->cccd_front_token : null,
                'cccd_back_url' => $profile->cccd_back_token ? '/api/v1/resident-cccd/'.$profile->cccd_back_token : null,
            ],
        ], 201);
    }

    /** Phục vụ ảnh CCCD lưu riêng tư theo token ngẫu nhiên 40 ký tự. */
    public function showCccdImage(string $token): StreamedResponse
    {
        $profile = ResidentProfile::query()
            ->where('cccd_front_token', $token)
            ->orWhere('cccd_back_token', $token)
            ->firstOrFail();

        $isFront = hash_equals((string) $profile->cccd_front_token, $token);
        $path = $isFront ? $profile->cccd_front_path : $profile->cccd_back_path;
        $mime = ($isFront ? $profile->cccd_front_mime : $profile->cccd_back_mime) ?: 'image/jpeg';

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Lưu ảnh CCCD vào thư mục riêng tư trên disk local (không công khai qua /storage). */
    private function storePrivateCccdImage(UploadedFile $file): array
    {
        $directory = 'resident-cccd/'.now()->format('Y/m');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs($directory, $filename, 'local');
        abort_if($storedPath === false, 500, 'Không thể lưu ảnh CCCD.');

        return [
            'path' => $storedPath,
            'token' => Str::random(40),
            'mime' => $file->getMimeType() ?: 'image/jpeg',
        ];
    }
}
