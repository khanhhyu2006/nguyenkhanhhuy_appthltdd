<?php

namespace App\Http\Controllers\ApiApp;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiApp\TenantLoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/** Đăng nhập và đăng xuất ứng dụng người thuê bằng token Sanctum. */
class AuthController extends Controller
{
    /** Kiểm tra tài khoản người thuê và cấp token API có thời hạn 30 ngày. */
    public function login(TenantLoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->where('role', 'user')->where('is_active', true)->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Email hoặc mật khẩu không đúng.');

        return response()->json([
            'token' => $user->createToken('tenant-mobile', ['tenant:read', 'tenant:write'], now()->addDays(30))->plainTextToken,
        ]);
    }

    /** Thu hồi token đang dùng để kết thúc phiên đăng nhập trên ứng dụng. */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
