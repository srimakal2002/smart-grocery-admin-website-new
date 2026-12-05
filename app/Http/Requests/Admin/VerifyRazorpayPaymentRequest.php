<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class VerifyRazorpayPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin !== null && $admin->hasRole(['super_admin', 'manager']);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'razorpay_order_id' => trim((string) $this->input('razorpay_order_id', '')),
            'razorpay_payment_id' => trim((string) $this->input('razorpay_payment_id', '')),
            'razorpay_signature' => trim((string) $this->input('razorpay_signature', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ];
    }
}
