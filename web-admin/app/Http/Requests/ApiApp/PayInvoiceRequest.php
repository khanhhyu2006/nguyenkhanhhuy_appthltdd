<?php

namespace App\Http\Requests\ApiApp;

use Illuminate\Foundation\Http\FormRequest;

class PayInvoiceRequest extends FormRequest
{
    /** Token người thuê được xác thực bởi middleware API trước khi vào request này. */
    public function authorize(): bool
    {
        return true;
    }

    /** Kiểm tra phương thức thanh toán, mã giao dịch và ghi chú thanh toán từ app. */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'in:bank_transfer,momo,vnpay,zalopay'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
