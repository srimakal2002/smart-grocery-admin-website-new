<?php

namespace App\Http\Requests\Store;

use App\Services\WebsiteSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('web') !== null;
    }

    public function rules(): array
    {
        $customerId = $this->user('web')?->id;
        $hasAddressId = $this->filled('address_id');
        $enabledMethods = app(WebsiteSettingsService::class)->enabledPaymentMethods();

        return [
            'address_id' => array_filter([
                'nullable',
                'integer',
                $customerId ? Rule::exists('customer_addresses', 'id')->where('user_id', $customerId) : null,
            ]),
            'recipient_name' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:120'],
            'phone' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:25'],
            'address_line_1' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:100'],
            'state' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:100'],
            'postal_code' => [$hasAddressId ? 'nullable' : 'required', 'string', 'max:20'],
            'payment_method' => ['required', Rule::in($enabledMethods)],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.in' => 'The selected payment method is currently unavailable.',
        ];
    }
}
