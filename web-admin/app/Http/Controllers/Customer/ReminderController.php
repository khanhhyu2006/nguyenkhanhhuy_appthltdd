<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Controller;
use App\Models\AdminNotice;
use App\Models\ServiceTemplate;
use App\Models\Subscription;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    // Tải thông báo nhắc hạn cho khách đang đăng nhập.
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $visible = Subscription::query()
            ->where('user_id', $userId)->whereNull('deleted_at')->whereIn('status', ['active', 'paused']);
        $upcoming = (clone $visible)->where('status', 'active')
            ->whereBetween('next_billing_date', [today()->toDateString(), today()->addDays(7)->toDateString()])->count();
        $subscriptions = $visible->with('template:id,official_cancel_url,logo_url,brand_color')->orderBy('next_billing_date')->paginate(12, ['*'], 'plans')->withQueryString();
        $rows = AdminNotice::with('subscription.template:id,logo_url')->where('user_id', $userId)->latest('id')->paginate(15, ['*'], 'notices')->withQueryString();

        $pending = Subscription::where('user_id', $userId)->whereNull('deleted_at')->where('status', 'pending')
            ->latest('id')->paginate(12, ['*'], 'pending')->withQueryString();
        $templates = ServiceTemplate::where('is_active', true)->orderBy('name')->pluck('name', 'id');
        $cycles = SubscriptionController::CYCLES;
        $subscription = new Subscription();

        return view('customer.reminders', compact('subscriptions', 'rows', 'upcoming', 'pending', 'templates', 'cycles', 'subscription'));
    }

    // Lưu thiết lập nhắc hạn của gói thuộc tài khoản hiện tại.
    public function update(Request $request, Subscription $subscription)
    {
        abort_unless((int) $subscription->user_id === (int) $request->user()->id && !$subscription->deleted_at
            && in_array($subscription->status, ['active', 'paused'], true), 404);
        $data = $request->validate(['reminder_days' => 'present|nullable|integer|min:0|max:90']);
        $subscription->forceFill(['reminder_days' => $data['reminder_days']])->save();

        return redirect()->route('customer.reminders')->with('status', 'Đã lưu mốc nhắc cho '.$subscription->service_name.'.');
    }
}
