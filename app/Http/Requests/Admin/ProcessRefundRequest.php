<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class ProcessRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = Auth::guard('admin')->user();

        return $admin !== null && $admin->hasRole(['super_admin', 'manager']);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'refund_reason' => trim((string) $this->input('refund_reason', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'refund_amount' => ['required', 'numeric', 'gt:0', 'max:9999999.99'],
            'refund_reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
