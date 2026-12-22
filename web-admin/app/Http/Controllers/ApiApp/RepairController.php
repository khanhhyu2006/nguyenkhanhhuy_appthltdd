<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\CreateRepairRequest;
use App\Models\Lease;
use App\Models\Repair;
use App\Models\RepairImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Tiếp nhận báo hỏng thiết bị hoặc sự cố phòng kèm ảnh hiện trường và lịch hẹn giờ có mặt. */
class RepairController extends Controller
{
    /** Kiểm tra hợp đồng còn hiệu lực rồi lưu yêu cầu sửa chữa, khung giờ hẹn và ảnh hiện trường (nếu có). */
    public function store(CreateRepairRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $preferredDate = $data['preferred_date'] ?? null;
        $preferredTimeSlot = filled($data['preferred_time_slot'] ?? null) ? trim($data['preferred_time_slot']) : null;

        $uploadedFiles = $request->file('images', []);
        if ($uploadedFiles instanceof UploadedFile) {
            $uploadedFiles = [$uploadedFiles];
        }

        $storedPaths = [];

        try {
            $repair = DB::transaction(function () use ($user, $data, $preferredDate, $preferredTimeSlot, $uploadedFiles, &$storedPaths): Repair {
                $lease = Lease::query()->accessibleToTenant($user->id)
                    ->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())
                    ->lockForUpdate()->find($data['lease_id']);
                abort_unless($lease, 404);

                $repair = $lease->repairs()->create([
                    'tenant_id' => $user->id,
                    'title' => trim($data['title']),
                    'description' => trim($data['description']),
                    'preferred_date' => $preferredDate,
                    'preferred_time_slot' => $preferredTimeSlot,
                ]);

                $directory = 'repairs/'.now()->format('Y/m');
                foreach (array_values($uploadedFiles) as $index => $file) {
                    if (! $file instanceof UploadedFile) {
                        continue;
                    }

                    $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
                    $filename = Str::uuid()->toString().'.'.$extension;
                    $storedPath = $file->storeAs($directory, $filename, 'public');
                    abort_if($storedPath === false, 500, 'Không thể lưu hình ảnh báo hỏng.');
                    $storedPaths[] = $storedPath;

                    $repair->images()->create([
                        'token' => Str::random(40),
                        'path' => $storedPath,
                        'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
                        'mime_type' => $file->getMimeType() ?: 'image/jpeg',
                        'size' => (int) ($file->getSize() ?: 0),
                        'sort_order' => $index,
                    ]);
                }

                return $repair->load('images');
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        $scheduleHint = trim(implode(' · ', array_filter([$preferredDate, $preferredTimeSlot])));
        $message = $scheduleHint !== ''
            ? "Đã gửi báo bảo trì với lịch hẹn có mặt ({$scheduleHint})."
            : 'Đã gửi báo hỏng.';

        return response()->json([
            'id' => $repair->id,
            'images' => $repair->images->map(fn (RepairImage $image): array => [
                'id' => $image->id,
                'url' => '/api/v1/repair-images/'.$image->token,
                'mime_type' => $image->mime_type,
            ])->values()->all(),
            'message' => $message,
        ], 201);
    }

    /** Trả về ảnh hiện trường báo hỏng theo token ngẫu nhiên đã lưu trong database. */
    public function showImage(string $token): StreamedResponse
    {
        $image = RepairImage::query()->where('token', $token)->firstOrFail();
        abort_unless(Storage::disk('public')->exists($image->path), 404);

        return Storage::disk('public')->response($image->path, null, [
            'Content-Type' => $image->mime_type,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
