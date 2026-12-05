<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Mở biểu mẫu đăng nhập quản trị.
    public function loginForm(Request $request)
    {
        return $request->user()?->isActiveAdministrator()
            ? redirect()->route('overview')
            : view('auth.login');
    }

    // Xử lý yêu cầu đăng nhập của quản trị viên.
    public function login(LoginRequest $request)
    {
        return $this->authenticate($request);
    }

    // Xác thực tài khoản và chọn bước tiếp theo cho phiên đăng nhập.
    private function authenticate(LoginRequest $request)
    {
        $credentials = $request->validated();
        // Nếu xác thực thất bại, trả về lỗi và giữ lại email đã nhập.
        if (! Auth::attempt($credentials + ['role' => 'admin', 'is_active' => 1])) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email hoặc mật khẩu chưa đúng, hoặc tài khoản đã bị khóa.']);
        }
        $request->session()->forget('admin_verified');
        $request->session()->regenerate();
        // Nếu là quản trị viên và có bật xác thực hai lớp, chuyển hướng đến bước xác minh.
        if ($request->user()->totp_secret) {
            $id = $request->user()->id;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put('admin_challenge', ['id' => $id, 'expires' => now()->addMinutes(5)->timestamp]);

            return redirect()->route('admin.challenge');
        }

        return redirect()->route('overview');
    }

    // Đăng xuất và kết thúc phiên hiện tại.
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
