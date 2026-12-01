<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\ExchangeRateSync;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SystemController extends Controller
{
    // Tải thông tin vận hành và cấu hình hệ thống.
    public function index()
    {
        $jobs = DB::table('jobs')->select('id', 'queue', 'attempts', 'available_at')->latest('id')->limit(20)->get();
        $failed = DB::table('failed_jobs')->select('uuid', 'queue', 'failed_at')->latest('id')->limit(30)->get();
        $rates = DB::table('exchange_rates')->orderByDesc('fetched_at')->limit(40)->get();
        $integrations = ['Gemini' => config('integrations.gemini_key'), 'Mailgun' => config('integrations.mailgun_signing_key'),
            'Telegram' => config('integrations.telegram_token'), 'SMTP' => config('mail.default') === 'smtp' && config('mail.mailers.smtp.host')];

        return view('admin.operations.settings', compact('jobs', 'failed', 'rates', 'integrations'));
    }

    // Yêu cầu chạy lại tác vụ hàng đợi bị lỗi.
    public function retry(Request $request)
    {
        $ids = $request->validate(['ids' => 'required|array|min:1|max:30', 'ids.*' => 'required|uuid|distinct|exists:failed_jobs,uuid'])['ids'];
        $exit = Artisan::call('queue:retry', ['id' => $ids]);
        if ($exit !== 0) throw ValidationException::withMessages(['ids' => 'Chưa thể đưa tác vụ vào lại hàng đợi.']);
        AuditTrail::record($request->user(), 'Thử lại tác vụ', count($ids).' tác vụ');

        return back()->with('status', 'Đã yêu cầu chạy lại tác vụ.');
    }

    // Kích hoạt đồng bộ tỷ giá và ghi nhận kết quả.
    public function rates(ExchangeRateSync $sync)
    {
        try {
            $count = $sync->run();
        } catch (\Throwable) {
            throw ValidationException::withMessages(['rates' => 'Nguồn tỷ giá chưa phản hồi. Bạn vẫn có thể nhập thủ công.']);
        }

        return back()->with('status', 'Đã đồng bộ '.$count.' tỷ giá.');
    }

    // Cấp địa chỉ nhận hóa đơn cho tài khoản.
    public function alias(User $user)
    {
        $domain = config('integrations.inbound_domain');
        abort_unless($user->role === 'user' && $domain && filter_var('test@'.$domain, FILTER_VALIDATE_EMAIL), 422);
        User::whereKey($user->id)->whereNull('inbound_email_alias')->update(['inbound_email_alias' => 'invoice-'.Str::lower(Str::random(28)).'@'.$domain]);

        return back()->with('status', 'Đã cấp địa chỉ chuyển tiếp.');
    }
}
