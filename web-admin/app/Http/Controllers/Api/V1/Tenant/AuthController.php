<?php

namespace App\Http\Controllers\Api\V1\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/** Login/logout endpoints for tenant app tokens. */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:72']);
        $user = User::where('email', $data['email'])->where('role', 'user')->where('is_active', true)->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 401, 'Email hoặc mật khẩu không đúng.');

        return response()->json([
            'token' => $user->createToken('tenant-mobile', ['tenant:read', 'tenant:write'], now()->addDays(30))->plainTextToken,
        ]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
