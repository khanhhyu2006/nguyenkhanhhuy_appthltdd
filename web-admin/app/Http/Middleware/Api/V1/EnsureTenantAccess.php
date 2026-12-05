<?php

namespace App\Http\Middleware\Api\V1;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/** Limits tenant API access to active tenant accounts with a read-capable app token. */
class EnsureTenantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        abort_unless($user?->role === 'user' && $user->is_active && $token instanceof PersonalAccessToken && $token->can('tenant:read'), 403);

        return $next($request);
    }
}
