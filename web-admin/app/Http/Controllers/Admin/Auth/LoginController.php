<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    /** Hiển thị biểu mẫu đăng nhập hoặc chuyển quản trị viên đã đăng nhập về tổng quan. */
    public function loginForm(Request $request)
    {
        return $request->user()?->isActiveAdministrator()
            ? redirect()->route('overview')
            : view('auth.login');
    }

    /** Nhận dữ liệu hợp lệ rồi chuyển sang quy trình xác thực quản trị viên. */
    public function login(LoginRequest $request)
    {
        return $this->authenticate($request);
    }

    /** Kiểm tra thông tin đăng nhập và điều hướng tới xác minh 2 lớp nếu được bật. */
    private function authenticate(LoginRequest $request)
    {
        $credentials = $request->validated();
        $admin = User::query()
            ->where('email', $credentials['email'])
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->first();

        if ($admin && (Hash::info($admin->password)['algoName'] ?? null) !== 'bcrypt') {
            if (hash_equals((string) $admin->password, (string) $credentials['password'])) {
                $admin->password = $credentials['password'];
                $admin->save();
            } else {
                return back()->withInput($request->only('email'))->withErrors(['email' => 'Email hoặc mật khẩu chưa đúng, hoặc tài khoản đã bị khóa.']);
            }
        }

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

    /** Đăng xuất, hủy phiên hiện tại và tạo mã CSRF mới. */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
