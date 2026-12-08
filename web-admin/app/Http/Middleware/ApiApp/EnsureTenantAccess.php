<?php

namespace App\Http\Middleware\ApiApp;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/** Chỉ cho tài khoản người thuê đang hoạt động dùng token có quyền đọc API. */
class EnsureTenantAccess
{
    /** Kiểm tra vai trò, trạng thái tài khoản và quyền của token trước khi xử lý API. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        abort_unless($user?->role === 'user' && $user->is_active && $token instanceof PersonalAccessToken && $token->can('tenant:read'), 403);

        return $next($request);
    }
}
