<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceTemplate;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public const CYCLES = ['weekly' => 'Tuần', 'monthly' => 'Tháng', 'quarterly' => 'Quý', 'yearly' => 'Năm'];

    // Mở biểu mẫu thêm gói cho khách đã chọn.
    public function create(User $user)
    {
        return $this->form($user, new Subscription());
    }

    // Tải gói hiện có để chỉnh sửa.
    public function edit(Subscription $subscription)
    {
        abort_if($subscription->deleted_at, 404);
        return $this->form(User::findOrFail($subscription->user_id), $subscription);
    }

    // Chuẩn bị khách hàng, gói và các lựa chọn cho biểu mẫu.
    private function form(User $user, Subscription $subscription)
    {
        $templates = ServiceTemplate::where('is_active', true)->orderBy('name')->pluck('name', 'id');

        return view('admin.records.subscription-form', ['owner' => $user, 'subscription' => $subscription,
            'templates' => $templates, 'cycles' => self::CYCLES]);
    }

    // Chuyển yêu cầu tạo gói mới vào quy trình lưu dùng chung.
    public function store(Request $request, User $user)
    {
        return $this->save($request, $user, new Subscription());
    }

    // Khách chỉ có thể gửi yêu cầu cho tài khoản đang đăng nhập.
    public function submit(Request $request)
    {
        return $this->save($request, $request->user(), new Subscription(), pending: true);
    }

    // Duyệt đúng một lần, đồng thời ghi nhật ký người duyệt.
    public function approve(Request $request, Subscription $subscription)
    {
        DB::transaction(function () use ($request, $subscription): void {
            $approved = Subscription::whereKey($subscription->id)->whereNull('deleted_at')
                ->where('status', 'pending')->update(['status' => 'active']);
            if ($approved) {
                AuditTrail::record($request->user(), 'Duyệt gói đăng ký', '#'.$subscription->id);
            }
        });

        return redirect()->route('record.subscription', $subscription);
    }

    // Cập nhật gói theo tài khoản đang sở hữu gói.
    public function update(Request $request, Subscription $subscription)
    {
        abort_if($subscription->deleted_at, 404);
        return $this->save($request, User::findOrFail($subscription->user_id), $subscription);
    }

    // Kiểm tra dữ liệu, tính kỳ đến hạn và quy đổi chi phí sang VND trước khi lưu.
    private function save(Request $request, User $user, Subscription $subscription, bool $pending = false)
    {
        $data = $request->validate([
            'template_id' => 'nullable|integer|exists:service_templates,id',
            'service_name' => 'required_without:template_id|nullable|string|max:150',
            'plan_name' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0|max:999999999|decimal:0,4',
            'currency' => 'required|in:VND,USD,EUR,GBP,JPY',
            'started_on' => 'required|date_format:Y-m-d|before:9998-01-01',
            'billing_cycle' => ['required', Rule::in(array_keys(self::CYCLES))],
            'reminder_days' => 'present|nullable|integer|min:0|max:90',
        ]);
        $template = ServiceTemplate::find($data['template_id'] ?? null);
        if ($pending && !empty($data['template_id']) && !$template?->is_active) {
            throw ValidationException::withMessages(['template_id' => 'Mẫu dịch vụ này hiện không khả dụng.']);
        }
        $start = Carbon::parse($data['started_on']);
        $end = match ($data['billing_cycle']) {
            'weekly' => $start->copy()->addWeek(),
            'monthly' => $start->copy()->addMonthNoOverflow(),
            'quarterly' => $start->copy()->addMonthsNoOverflow(3),
            'yearly' => $start->copy()->addYearNoOverflow(),
        };
        $rate = $data['currency'] === 'VND' ? 1 : DB::table('exchange_rates')->where('currency_code', $data['currency'])
            ->orderByDesc('fetched_at')->orderByDesc('id')->value('rate_to_vnd');
        if (!$rate) throw ValidationException::withMessages(['currency' => 'Chưa có tỷ giá cho loại tiền này.']);

        // Nếu gói đã tồn tại và loại tiền không thay đổi, đánh dấu nếu có tăng giá.
        if ($subscription->exists && $subscription->currency === $data['currency'] && (float) $subscription->amount > 0) {
            $data['price_hike_flagged'] = (float) $data['amount'] > (float) $subscription->amount;
        }
        $data['service_name'] = $template?->name ?? $data['service_name'];
        $data['category_id'] = $template?->category_id ?? $subscription->category_id;
        $data['template_id'] = $template?->id;
        $data['amount_vnd'] = round((float) $data['amount'] * (float) $rate, 4);
        if ($data['amount_vnd'] >= 1e15) throw ValidationException::withMessages(['amount' => 'Số tiền quy đổi quá lớn.']);
        if (!$subscription->exists || $subscription->started_on !== $data['started_on'] || $subscription->billing_cycle !== $data['billing_cycle']) {
            $data['next_billing_date'] = $end->toDateString();
        }

        // Lưu dữ liệu trong một giao dịch cơ sở dữ liệu để đảm bảo tính nhất quán và ghi lại hành động vào nhật ký kiểm toán.
        if ($pending) {
            $data['status'] = 'pending';
        }
        DB::transaction(function () use ($request, $user, $subscription, $data, $pending): void {
            $action = $pending ? 'Gửi gói chờ duyệt' : ($subscription->exists ? 'Cập nhật gói' : 'Thêm gói');
            $subscription->forceFill($data + ['user_id' => $user->id])->save();
            AuditTrail::record($request->user(), $action, '#'.$subscription->id);
        });

        if ($pending) {
            return redirect()->route('customer.reminders')->with('status', 'Đã gửi gói. Bạn có thể quản lý gói sau khi admin duyệt.');
        }

        return redirect()->route('record.subscription', $subscription)->with('status', 'Đã lưu thông tin gói.');
    }
}
