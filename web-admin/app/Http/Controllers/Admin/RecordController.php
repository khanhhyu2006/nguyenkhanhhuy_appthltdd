<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GroupSplit;
use App\Models\IngestionLog;
use App\Models\IngestionReview;
use App\Models\Subscription;
use App\Models\SubscriptionGroup;
use App\Models\SupportCase;
use App\Models\User;
use App\Services\AuditTrail;
use App\Services\RenewalReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RecordController extends Controller
{
    // Hiển thị hồ sơ khách và dữ liệu liên quan.
    public function user(User $user)
    {
        $subscriptions = Subscription::where('user_id', $user->id)->whereNull('deleted_at')->latest('id')->get();
        $cases = SupportCase::where('user_id', $user->id)->latest('id')->get();

        $groups = SubscriptionGroup::where('host_user_id', $user->id)->orderBy('group_name')->get();
        return view('admin.records.user', compact('user', 'subscriptions', 'cases', 'groups'));
    }

    // Đổi trạng thái hoạt động của tài khoản.
    public function toggleUser(Request $request, User $user)
    {
        abort_unless($user->role === 'user', 403);
        DB::transaction(function () use ($request, $user): void {
            $user->forceFill(['is_active' => !$user->is_active])->save();
            AuditTrail::record($request->user(), $user->is_active ? 'Mở khóa tài khoản' : 'Khóa tài khoản', 'Người dùng #'.$user->id);
        });

        return back()->with('status', 'Đã cập nhật tài khoản.');
    }

    // Tạo yêu cầu hỗ trợ cho khách.
    public function openCase(Request $request, User $user)
    {
        abort_unless($user->role === 'user', 403);
        $data = $request->validate(['subject' => 'required|string|max:120', 'body' => 'required|string|max:900']);
        DB::transaction(function () use ($request, $user, $data): void {
            $case = new SupportCase();
            $case->forceFill($data + ['user_id' => $user->id])->save();
            AuditTrail::record($request->user(), 'Tạo yêu cầu hỗ trợ', '#'.$case->id);
        });

        return back()->with('status', 'Đã tạo yêu cầu hỗ trợ.');
    }

    // Đánh dấu yêu cầu hỗ trợ đã đóng.
    public function closeCase(Request $request, SupportCase $case)
    {
        $data = $request->validate(['resolution' => 'required|string|max:700']);
        DB::transaction(function () use ($request, $case, $data): void {
            $updated = SupportCase::whereKey($case->id)->whereNull('closed_at')->update($data + ['closed_at' => now()]);
            if ($updated) AuditTrail::record($request->user(), 'Đóng yêu cầu hỗ trợ', '#'.$case->id);
        });

        return back()->with('status', 'Yêu cầu đã được đóng.');
    }

    // Tải chủ gói, số ngày còn lại và thông báo của kỳ hiện tại.
    public function subscription(Subscription $subscription)
    {
        abort_if($subscription->deleted_at, 404);
        $owner = User::findOrFail($subscription->user_id);

        $reminder = $subscription->next_billing_date ? \App\Models\AdminNotice::where('dedupe_key', $subscription->reminderKey())->first() : null;
        $daysLeft = $subscription->daysUntilRenewal();

        return view('admin.records.subscription', compact('subscription', 'owner', 'reminder', 'daysLeft'));
    }

    // Đánh dấu ngừng theo dõi gói trong BillTrack.
    public function cancel(Request $request, Subscription $subscription)
    {
        DB::transaction(function () use ($request, $subscription): void {
            $updated = Subscription::whereKey($subscription->id)->whereNull('deleted_at')->whereIn('status', ['active', 'paused'])
                ->update(['status' => 'cancelled']);
            if ($updated) AuditTrail::record($request->user(), 'Hủy theo dõi gói', '#'.$subscription->id);
        });

        return back()->with('status', 'Gói đã được cập nhật trong BillTrack.');
    }

    // Tạo nhắc hạn thủ công cho chủ gói.
    public function remind(Request $request, Subscription $subscription, RenewalReminder $reminder)
    {
        abort_if($subscription->deleted_at || $subscription->status !== 'active' || !$subscription->next_billing_date || $subscription->daysUntilRenewal() < 0, 422);
        abort_unless($subscription->owner?->is_active, 422);
        $created = $reminder->record($subscription, $request->user());

        return back()->with('status', $created ? 'Đã tạo nhắc hạn.' : 'Kỳ này đã có thông báo nhắc hạn.');
    }

    // Lưu số ngày nhắc trước kỳ hạn.
    public function updateReminder(Request $request, Subscription $subscription)
    {
        abort_if($subscription->deleted_at, 404);
        $data = $request->validate(['reminder_days' => 'present|nullable|integer|min:0|max:90']);
        DB::transaction(function () use ($request, $subscription, $data): void {
            $subscription->forceFill(['reminder_days' => $data['reminder_days']])->save();
            AuditTrail::record($request->user(), 'Đổi mốc nhắc hạn', 'Gói #'.$subscription->id);
        });

        return back()->with('status', 'Đã lưu mốc nhắc hạn.');
    }

    // Tạo khoản chia chi phí cho gói.
    public function split(Request $request, Subscription $subscription)
    {
        abort_if($subscription->deleted_at || $subscription->status !== 'active', 422);
        $data = $request->validate(['name' => 'required|string|max:120', 'members' => 'required|string|max:1200']);
        $names = preg_split('/\R/u', $data['members']);
        $names = array_values(array_filter(array_map('trim', $names), fn ($name) => $name !== ''));
        validator(['members' => $names], ['members' => 'required|array|min:2|max:20', 'members.*' => 'required|string|max:100|distinct'])->validate();
        DB::transaction(function () use ($request, $subscription, $data, $names): void {
            $group = new SubscriptionGroup();
            $group->forceFill(['subscription_id' => $subscription->id, 'host_user_id' => $subscription->user_id,
                'group_name' => $data['name'], 'split_mode' => 'equal'])->save();
            $total = (int) round((float) $subscription->amount_vnd);
            $count = count($names);
            foreach ($names as $index => $name) {
                $split = new GroupSplit();
                $split->forceFill(['group_id' => $group->id, 'member_name' => $name, 'billing_period' => today()->format('Y-m'),
                    'amount_due' => intdiv($total, $count) + (int) ($index < $total % $count), 'payment_status' => 'unpaid'])->save();
            }
            AuditTrail::record($request->user(), 'Chia hóa đơn', 'Nhóm #'.$group->id);
        });

        return redirect()->route('dataset', 'group-splits')->with('status', 'Đã chia hóa đơn.');
    }

    // Đánh dấu khoản chia đã được thanh toán.
    public function paid(Request $request, GroupSplit $split)
    {
        DB::transaction(function () use ($request, $split): void {
            $updated = GroupSplit::whereKey($split->id)->where('payment_status', 'unpaid')->update(['payment_status' => 'paid', 'paid_at' => now()]);
            if ($updated) AuditTrail::record($request->user(), 'Xác nhận đã đóng', 'Khoản #'.$split->id);
        });

        return back()->with('status', 'Đã ghi nhận thanh toán.');
    }

    // Trả ảnh hóa đơn lưu cùng nhật ký bóc tách.
    public function image(IngestionLog $log)
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        abort_unless($log->image_path && $disk->exists($log->image_path), 404);
        return $disk->response($log->image_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    // Mở chi tiết dữ liệu đầu vào và kết quả bóc tách.
    public function ingestion(IngestionLog $log)
    {
        $review = IngestionReview::where('log_id', $log->id)->first();

        return view('admin.records.ingestion', compact('log', 'review'));
    }

    // Lưu kết quả kiểm duyệt của quản trị viên.
    public function review(Request $request, IngestionLog $log)
    {
        abort_if($log->status === 'pending', 422);
        $values = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => 'required|string|max:700',
            'output' => 'nullable|required_if:decision,approved|json|max:3500',
        ]);
        $output = $values['decision'] === 'approved' ? json_decode($values['output'], true) : null;
        // Nếu quyết định là phê duyệt, xác thực dữ liệu đầu ra đã giải mã.
        if ($values['decision'] === 'approved') {
            $output = validator(['output' => $output], [
                'output' => 'required|array:service_name,amount,currency,next_billing_date',
                'output.service_name' => 'required|string|max:150',
                'output.amount' => 'required|numeric|min:0',
                'output.currency' => 'required|regex:/^[A-Z]{3}$/',
                'output.next_billing_date' => 'required|date_format:Y-m-d',
            ])->validate()['output'];
        }
        DB::transaction(function () use ($request, $log, $values, $output): void {
            IngestionReview::unguarded(fn () => IngestionReview::updateOrCreate(['log_id' => $log->id], [
                'actor_id' => $request->user()->id, 'decision' => $values['decision'], 'note' => $values['note'], 'output' => $output,
            ]));
            AuditTrail::record($request->user(), 'Kiểm định hóa đơn', '#'.$log->id);
        });

        return back()->with('status', 'Đã lưu kiểm định.');
    }
}
