<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasRole([Admin::ROLE_SUPER_ADMIN, Admin::ROLE_MANAGER]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cod_enabled' => $this->boolean('cod_enabled'),
            'razorpay_enabled' => $this->boolean('razorpay_enabled'),
            'clear_razorpay_key_id' => $this->boolean('clear_razorpay_key_id'),
            'clear_razorpay_key_secret' => $this->boolean('clear_razorpay_key_secret'),
            'razorpay_key_id' => $this->filled('razorpay_key_id') ? trim((string) $this->input('razorpay_key_id')) : null,
            'razorpay_key_secret' => $this->filled('razorpay_key_secret') ? trim((string) $this->input('razorpay_key_secret')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'cod_enabled' => ['required', 'boolean'],
            'razorpay_enabled' => ['required', 'boolean'],
            'razorpay_key_id' => ['nullable', 'string', 'min:6', 'max:120', 'regex:/^\S+$/'],
            'razorpay_key_secret' => ['nullable', 'string', 'min:6', 'max:200', 'regex:/^\S+$/'],
            'clear_razorpay_key_id' => ['boolean'],
            'clear_razorpay_key_secret' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'razorpay_key_id.regex' => 'Razorpay Key ID cannot contain spaces.',
            'razorpay_key_secret.regex' => 'Razorpay Key Secret cannot contain spaces.',
        ];
    }
}
