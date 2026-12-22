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

        $passwordValid = false;
        if ($user) {
            if ((Hash::info($user->password)['algoName'] ?? null) === 'bcrypt') {
                $passwordValid = Hash::check($data['password'], $user->password);
            } elseif (hash_equals((string) $user->password, (string) $data['password'])) {
                $user->password = $data['password'];
                $user->save();
                $passwordValid = true;
            }
        }

        abort_unless($passwordValid, 401, 'Email hoặc mật khẩu không đúng.');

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

    /** Cho phép người thuê đổi mật khẩu ngay trong ứng dụng và thu hồi token ở các thiết bị khác. */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:72'],
            'new_password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
            'new_password.max' => 'Mật khẩu mới tối đa 72 ký tự.',
            'new_password.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.',
            'new_password.different' => 'Mật khẩu mới phải khác mật khẩu hiện tại.',
        ]);

        $user = $request->user();
        $currentMatches = (Hash::info($user->password)['algoName'] ?? null) === 'bcrypt'
            ? Hash::check($data['current_password'], $user->password)
            : hash_equals((string) $user->password, (string) $data['current_password']);

        if (! $currentMatches) {
            return response()->json([
                'message' => 'Mật khẩu hiện tại không đúng.',
            ], 422);
        }

        $user->password = $data['new_password'];
        $user->save();

        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId !== null) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json([
            'message' => 'Đã đổi mật khẩu thành công. Các thiết bị khác đã được đăng xuất.',
        ]);
    }
}
