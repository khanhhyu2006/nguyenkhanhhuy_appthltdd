        <label>Dịch vụ trong kho mẫu <select name="template_id"><option value="">Nhập tên riêng</option>
            @foreach ($templates as $id => $name)<option value="{{ $id }}" @selected((string) old('template_id', $subscription->template_id) === (string) $id)>{{ $name }}</option>@endforeach
        </select></label>
        <label>Tên dịch vụ tự nhập <input name="service_name" maxlength="150" value="{{ old('service_name', $subscription->service_name) }}"></label>
        <label>Tên gói cước <input name="plan_name" maxlength="255" value="{{ old('plan_name', $subscription->plan_name) }}"></label>
        <label>Số tiền mỗi kỳ <input type="number" name="amount" min="0" step="0.0001" required value="{{ old('amount', $subscription->amount) }}"></label>
        <label>Tiền tệ <select name="currency">@foreach (['VND','USD','EUR','GBP','JPY'] as $currency)
            <option @selected(old('currency', $subscription->currency ?? 'VND') === $currency)>{{ $currency }}</option>@endforeach
        </select></label>
        <label>Bắt đầu kỳ đăng ký <input type="date" name="started_on" required value="{{ old('started_on', $subscription->started_on ?? ($subscription->exists ? '' : today()->toDateString())) }}"></label>
        <label>Chu kỳ <select name="billing_cycle">@foreach ($cycles as $cycle => $label)
            <option value="{{ $cycle }}" @selected(old('billing_cycle', $subscription->billing_cycle ?? 'monthly') === $cycle)>{{ $label }}</option>@endforeach
        </select></label>
        <label>Nhắc trước bao nhiêu ngày <input type="number" name="reminder_days" min="0" max="90" value="{{ old('reminder_days', $subscription->exists ? $subscription->reminder_days : 3) }}"></label>
        <p class="muted wide">Ngày đến hạn được tính từ ngày bắt đầu kỳ và chu kỳ. Nhập 0 để nhắc đúng ngày hoặc để trống để tắt nhắc.</p>
