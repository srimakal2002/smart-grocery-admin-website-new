<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasRole([Admin::ROLE_SUPER_ADMIN, Admin::ROLE_MANAGER]);
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:120'],
            'store_email' => ['required', 'email', 'max:120'],
            'store_phone' => ['required', 'string', 'max:30'],
            'store_address' => ['required', 'string', 'max:500'],
            'store_city' => ['required', 'string', 'max:100'],
            'store_state' => ['required', 'string', 'max:100'],
            'store_country' => ['required', 'string', 'max:100'],
            'store_pincode' => ['required', 'string', 'max:20'],
        ];
    }
}
