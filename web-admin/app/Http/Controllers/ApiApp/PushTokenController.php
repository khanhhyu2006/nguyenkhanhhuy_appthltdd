<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Models\PushToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Đăng ký và hủy Expo Push Token của thiết bị người thuê. */
class PushTokenController extends Controller
{
    /** Lưu hoặc cập nhật token nhận thông báo đẩy gắn với tài khoản người thuê đang đăng nhập. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255', 'regex:/^(ExponentPushToken|ExpoPushToken)\[.+\]$/'],
            'platform' => ['required', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ], [
            'token.required' => 'Thiếu mã thông báo đẩy của thiết bị.',
            'token.regex' => 'Mã Expo Push Token không hợp lệ.',
            'platform.in' => 'Nền tảng thiết bị phải là android hoặc ios.',
        ]);

        $record = PushToken::query()->updateOrCreate(
            ['token' => $data['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $data['platform'],
                'device_name' => isset($data['device_name']) ? trim($data['device_name']) : null,
                'last_seen_at' => now(),
            ],
        );

        return response()->json([
            'id' => $record->id,
            'message' => 'Đã bật nhận thông báo đẩy trên thiết bị này.',
        ]);
    }

    /** Hủy token khi người thuê đăng xuất hoặc tắt nhận thông báo. */
    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        PushToken::query()
            ->where('user_id', $request->user()->id)
            ->where('token', $data['token'])
            ->delete();

        return response()->json([
            'message' => 'Đã hủy đăng ký thông báo đẩy cho thiết bị này.',
        ]);
    }
}
