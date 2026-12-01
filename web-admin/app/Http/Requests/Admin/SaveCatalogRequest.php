<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveCatalogRequest extends FormRequest
{
    // Chuẩn hóa dữ liệu biểu mẫu trước khi kiểm tra.
    protected function prepareForValidation(): void
    {
        if ($this->route('id') !== null) {
            $this->merge(['id' => $this->route('id')]);
        }
    }

    // Chọn bộ quy tắc kiểm tra theo danh mục đang sửa.
    public function rules(): array
    {
        $config = config('admin.'.$this->route('section'));
        $table = $config['table'];
        $rules = $config['rules'];
        $rules['id'] = ['nullable', 'integer', Rule::exists($table, 'id')];

        if (isset($rules['slug'])) {
            $unique = Rule::unique($table, 'slug');
            $id = filter_var($this->input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $rules['slug'][] = $id ? $unique->ignore($id) : $unique;
        }

        if ($this->route('section') === 'templates') $rules['logo_file'] = 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048';
        return $rules;
    }

    // Kiểm tra thêm các điều kiện sau khi chạy quy tắc cơ bản.
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route('section') !== 'templates' || $validator->errors()->has('plans_json')) {
                return;
            }

            $json = $this->input('plans_json');
            if ($json === null || $json === '') {
                return;
            }

            $plans = json_decode($json, true);
            if (!is_array($plans) || !array_is_list($plans) || !str_starts_with(ltrim($json), '[')) {
                $validator->errors()->add('plans_json', 'Gói cước phải là mảng JSON.');
                return;
            }

            $rules = [
                'name' => 'required|string|max:120',
                'amount' => 'required|numeric|min:0',
                'currency' => 'required|regex:/^[A-Z]{3}$/',
                'cycle' => 'required|in:weekly,monthly,quarterly,yearly,custom',
                'custom_days' => 'required_if:cycle,custom|nullable|integer|min:1|max:999',
            ];
            foreach ($plans as $plan) {
                if (!is_array($plan) || validator($plan, $rules)->fails()) {
                    $validator->errors()->add('plans_json', 'Kiểm tra tên, giá, tiền tệ và chu kỳ của từng gói.');
                    return;
                }
            }
        }];
    }
}
