<?php

namespace App\Http\Middleware\Admin;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    /** Chặn người chưa đăng nhập, tài khoản bị khóa hoặc admin thiếu quyền truy cập. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }
        abort_unless($user->isActiveAdministrator(), 403);

        if ($user->totp_secret && ! hash_equals(hash('sha256', $user->totp_secret), (string) $request->session()->get('admin_verified'))) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        if (! $user->isSuperAdmin()) {
            $catalog = $request->routeIs('catalog*') && $request->route('section') === 'templates';
            $users = $request->routeIs('dataset') && $request->route('section') === 'users';
            abort_unless($catalog || $users || $request->routeIs('overview', 'rentals.*', 'record.user', 'record.case.*'), 403);
        }

        return $next($request);
    }
}
