<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeliverySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasRole([Admin::ROLE_SUPER_ADMIN, Admin::ROLE_MANAGER]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'delivery_enabled' => $this->boolean('delivery_enabled'),
            'free_delivery_min_amount' => $this->filled('free_delivery_min_amount') ? $this->input('free_delivery_min_amount') : 0,
            'min_order_amount' => $this->filled('min_order_amount') ? $this->input('min_order_amount') : 0,
            'currency_symbol' => $this->filled('currency_symbol') ? trim((string) $this->input('currency_symbol')) : '₹',
        ]);
    }

    public function rules(): array
    {
        return [
            'delivery_enabled' => ['required', 'boolean'],
            'delivery_charge' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'free_delivery_min_amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'min_order_amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'estimated_delivery_time' => ['nullable', 'string', 'max:100'],
            'currency_symbol' => ['required', 'string', 'max:10'],
        ];
    }
}
