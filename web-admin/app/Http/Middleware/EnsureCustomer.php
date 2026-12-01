<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomer
{
    // Kiểm tra phiên khách hàng trước khi mở cổng khách.
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('customer.login');
        }
        abort_unless($user->role === 'user' && $user->is_active, 403);

        return $next($request);
    }
}
