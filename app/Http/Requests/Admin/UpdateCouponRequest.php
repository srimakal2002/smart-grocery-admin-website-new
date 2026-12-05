<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasRole([Admin::ROLE_SUPER_ADMIN, Admin::ROLE_MANAGER]);
    }

    protected function prepareForValidation(): void
    {
        $code = strtoupper(trim((string) $this->input('code', '')));
        $type = (string) $this->input('type', Coupon::TYPE_PERCENTAGE);

        $this->merge([
            'code' => $code,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'min_order_amount' => $this->filled('min_order_amount') ? $this->input('min_order_amount') : 0,
            'max_discount_amount' => $type === Coupon::TYPE_PERCENTAGE && $this->filled('max_discount_amount')
                ? $this->input('max_discount_amount')
                : null,
            'usage_limit' => $this->filled('usage_limit') ? $this->input('usage_limit') : null,
            'per_customer_limit' => $this->filled('per_customer_limit') ? $this->input('per_customer_limit') : null,
            'starts_at' => $this->filled('starts_at') ? $this->input('starts_at') : null,
            'expires_at' => $this->filled('expires_at') ? $this->input('expires_at') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');
        $type = $this->input('type', Coupon::TYPE_PERCENTAGE);

        return [
            'code' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($coupon?->id ?? $coupon),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'type' => ['required', Rule::in([Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED])],
            'value' => array_filter([
                'required',
                'numeric',
                'gt:0',
                $type === Coupon::TYPE_PERCENTAGE ? 'max:100' : 'max:999999.99',
            ]),
            'min_order_amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'max_discount_amount' => ['nullable', 'numeric', 'gt:0', 'max:999999.99'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_customer_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => array_filter([
                'nullable',
                'date',
                $this->filled('starts_at') ? 'after_or_equal:starts_at' : null,
            ]),
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Coupon code may only contain uppercase letters, numbers, hyphens (-), and underscores (_).',
            'code.unique' => 'This coupon code already exists. Please use a unique code.',
            'value.max' => 'Percentage discount value cannot exceed 100%.',
            'expires_at.after_or_equal' => 'Expiry date must be equal to or after the start date.',
        ];
    }
}
