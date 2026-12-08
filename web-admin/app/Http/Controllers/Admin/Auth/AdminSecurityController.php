<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

class AdminSecurityController extends Controller
{
    /** Mở màn hình nhập mã 2 lớp khi phiên xác minh còn hiệu lực. */
    public function challenge(Request $request)
    {
        return $request->session()->has('admin_challenge') ? view('auth.challenge') : redirect()->route('login');
    }

    /** Kiểm tra mã TOTP, chống dùng lại mã cũ rồi hoàn tất phiên quản trị. */
    public function verify(Request $request, Google2FA $totp)
    {
        $pending = $request->session()->get('admin_challenge');
        // Nếu không có thách thức đang chờ xử lý hoặc đã hết hạn, xóa thách thức và chuyển hướng về trang đăng nhập.
        if (! $pending || $pending['expires'] < now()->timestamp) {
            $request->session()->forget('admin_challenge');

            return redirect()->route('login');
        }
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        $user = DB::transaction(function () use ($pending, $code, $totp) {
            $user = User::lockForUpdate()->find($pending['id']);
            if (! $user?->isActiveAdministrator() || ! $user->totp_secret) {
                return null;
            }
            $step = $totp->verifyKeyNewer($user->totp_secret, $code, $user->totp_last_step);
            if ($step === false) {
                return null;
            }
            $user->forceFill(['totp_last_step' => $step])->save();

            return $user;
        });
        // Nếu không tìm thấy người dùng hoặc mã không hợp lệ, trả về lỗi.
        if (! $user) {
            return back()->withErrors(['code' => 'Mã xác thực không hợp lệ hoặc đã được sử dụng.']);
        }
        Auth::login($user);
        $request->session()->forget('admin_challenge');
        $request->session()->regenerate();
        $request->session()->put('admin_verified', hash('sha256', $user->totp_secret));

        return redirect()->route('overview');
    }
}
