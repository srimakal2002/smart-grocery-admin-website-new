<?php

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSocialSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return $admin instanceof Admin && $admin->hasRole([Admin::ROLE_SUPER_ADMIN, Admin::ROLE_MANAGER]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'facebook_url' => $this->filled('facebook_url') ? trim((string) $this->input('facebook_url')) : null,
            'instagram_url' => $this->filled('instagram_url') ? trim((string) $this->input('instagram_url')) : null,
            'youtube_url' => $this->filled('youtube_url') ? trim((string) $this->input('youtube_url')) : null,
            'whatsapp_url' => $this->filled('whatsapp_url') ? trim((string) $this->input('whatsapp_url')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'facebook_url' => ['nullable', 'url', 'max:255'],
            'instagram_url' => ['nullable', 'url', 'max:255'],
            'youtube_url' => ['nullable', 'url', 'max:255'],
            'whatsapp_url' => ['nullable', 'url', 'max:255'],
        ];
    }
}
