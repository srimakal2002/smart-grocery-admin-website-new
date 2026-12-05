<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

class WebsiteSettingsService
{
    public const SECRET_KEYS = [
        'razorpay_key_id_encrypted',
        'razorpay_key_secret_encrypted',
        'razorpay_key_id',
        'razorpay_key_secret',
    ];

    public static function defaults(): array
    {
        return [
            // General Settings
            'site_name' => 'FreshMart Smart Grocery',
            'site_logo' => null,
            'site_favicon' => null,
            'site_tagline' => 'Fresh organic groceries delivered daily',
            'site_description' => 'Your trusted online supermarket for farm-fresh produce, dairy, staples, and household essentials.',
            'contact_email' => 'support@freshmart.local',
            'phone_number' => '+91 98765 43210',
            'whatsapp_number' => '+91 98765 43210',
            'address' => '120 Organic Market Way, Green Valley',
            'copyright_text' => 'FreshMart Smart Grocery. All rights reserved.',

            // Store Information
            'store_name' => 'FreshMart Flagship Store',
            'store_email' => 'store@freshmart.local',
            'store_phone' => '+91 98765 43210',
            'store_address' => '120 Organic Market Way, Green Valley',
            'store_city' => 'Bengaluru',
            'store_state' => 'Karnataka',
            'store_country' => 'India',
            'store_pincode' => '560001',

            // Delivery Settings
            'delivery_enabled' => '1',
            'delivery_charge' => '25.00',
            'free_delivery_min_amount' => '0.00',
            'min_order_amount' => '0.00',
            'estimated_delivery_time' => '30 - 45 mins',
            'currency_symbol' => '₹',

            // Social Media Settings
            'facebook_url' => '',
            'instagram_url' => '',
            'youtube_url' => '',
            'whatsapp_url' => '',

            // Payment Settings (Public toggles only)
            'cod_enabled' => '1',
            'razorpay_enabled' => '1',

            // SEO Settings
            'meta_title' => 'FreshMart Smart Grocery - Fresh Produce & Daily Essentials',
            'meta_description' => 'Order farm-fresh fruits, vegetables, dairy, and pantry staples online with fast doorstep delivery.',
            'meta_keywords' => 'smart grocery, fresh vegetables, organic fruits, online supermarket',
            'website_url' => config('app.url', 'http://localhost'),
            'og_image' => null,
        ];
    }

    /**
     * Return all public/storefront settings from cache, strictly excluding
     * any payment credentials or secret keys.
     *
     * @return array<string, mixed>
     */
    public function getPublicSettings(): array
    {
        $defaults = self::defaults();

        try {
            if (! Schema::hasTable('settings')) {
                return $this->enrichPublicUrls($defaults);
            }
        } catch (Throwable) {
            return $this->enrichPublicUrls($defaults);
        }

        $stored = Cache::remember(Setting::CACHE_KEY, now()->addHours(12), function () {
            return Setting::query()
                ->whereNotIn('key', self::SECRET_KEYS)
                ->where('group', '!=', 'payment_secret')
                ->pluck('value', 'key')
                ->all();
        });

        $merged = array_merge($defaults, array_filter(
            $stored,
            static fn ($val) => $val !== null
        ));

        return $this->enrichPublicUrls($merged);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (in_array($key, self::SECRET_KEYS, true)) {
            return $default;
        }

        $all = $this->getPublicSettings();

        return $all[$key] ?? $default;
    }

    public function isDeliveryEnabled(): bool
    {
        return filter_var($this->get('delivery_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public function isCodEnabled(): bool
    {
        return filter_var($this->get('cod_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public function isRazorpayEnabled(): bool
    {
        return filter_var($this->get('razorpay_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<int, string>
     */
    public function enabledPaymentMethods(): array
    {
        $methods = [];

        if ($this->isCodEnabled()) {
            $methods[] = 'cod';
        }

        if ($this->isRazorpayEnabled()) {
            $methods[] = 'razorpay';
        }

        return $methods;
    }

    public function calculateDeliveryCharge(float $subtotal): float
    {
        if (! $this->isDeliveryEnabled()) {
            return 0.0;
        }

        $baseCharge = max(0.0, (float) $this->get('delivery_charge', 0));
        $freeMin = max(0.0, (float) $this->get('free_delivery_min_amount', 0));

        if ($freeMin > 0 && $subtotal >= $freeMin) {
            return 0.0;
        }

        return round($baseCharge, 2);
    }

    public function getMinimumOrderAmount(): float
    {
        return max(0.0, (float) $this->get('min_order_amount', 0));
    }

    /**
     * Save a batch of non-secret settings inside a transaction and bust cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function updateGroup(string $group, array $values): void
    {
        DB::transaction(function () use ($group, $values) {
            foreach ($values as $key => $value) {
                if (in_array($key, self::SECRET_KEYS, true)) {
                    continue;
                }

                Setting::setValue($key, $value === null ? null : (string) $value, $group);
            }
        });

        $this->clearCache();
    }

    /**
     * Encrypt and store Razorpay credentials without ever exposing them in public settings cache.
     */
    public function updateRazorpayCredentials(?string $keyId, ?string $keySecret, bool $clearKeyId = false, bool $clearKeySecret = false): void
    {
        DB::transaction(function () use ($keyId, $keySecret, $clearKeyId, $clearKeySecret) {
            if ($clearKeyId) {
                Setting::query()->where('key', 'razorpay_key_id_encrypted')->delete();
            } elseif ($keyId !== null && trim($keyId) !== '') {
                Setting::setValue(
                    'razorpay_key_id_encrypted',
                    Crypt::encryptString(trim($keyId)),
                    'payment_secret'
                );
            }

            if ($clearKeySecret) {
                Setting::query()->where('key', 'razorpay_key_secret_encrypted')->delete();
            } elseif ($keySecret !== null && trim($keySecret) !== '') {
                Setting::setValue(
                    'razorpay_key_secret_encrypted',
                    Crypt::encryptString(trim($keySecret)),
                    'payment_secret'
                );
            }
        });

        $this->clearCache();
    }

    /**
     * Resolve Razorpay Key ID on the server only (environment config takes precedence).
     */
    public function getRazorpayKeyId(): ?string
    {
        $envValue = (string) config('services.razorpay.key_id');
        if ($envValue !== '') {
            return $envValue;
        }

        return $this->decryptSecretKey('razorpay_key_id_encrypted');
    }

    /**
     * Resolve Razorpay Key Secret on the server only (environment config takes precedence).
     */
    public function getRazorpayKeySecret(): ?string
    {
        $envValue = (string) config('services.razorpay.key_secret');
        if ($envValue !== '') {
            return $envValue;
        }

        return $this->decryptSecretKey('razorpay_key_secret_encrypted');
    }

    /**
     * Admin-only masked indicator showing whether credentials exist without revealing plaintext.
     *
     * @return array<string, mixed>
     */
    public function getPaymentCredentialStatus(): array
    {
        $envKeyId = (string) config('services.razorpay.key_id');
        $envKeySecret = (string) config('services.razorpay.key_secret');
        $dbKeyId = $this->decryptSecretKey('razorpay_key_id_encrypted');
        $dbKeySecret = $this->decryptSecretKey('razorpay_key_secret_encrypted');

        $effectiveKeyId = $envKeyId !== '' ? $envKeyId : $dbKeyId;
        $effectiveKeySecret = $envKeySecret !== '' ? $envKeySecret : $dbKeySecret;

        return [
            'key_id_configured' => $effectiveKeyId !== null && $effectiveKeyId !== '',
            'key_id_source' => $envKeyId !== '' ? 'env' : ($dbKeyId ? 'encrypted_db' : 'none'),
            'key_id_masked' => $this->maskCredential($effectiveKeyId),
            'key_secret_configured' => $effectiveKeySecret !== null && $effectiveKeySecret !== '',
            'key_secret_source' => $envKeySecret !== '' ? 'env' : ($dbKeySecret ? 'encrypted_db' : 'none'),
            'key_secret_masked' => $this->maskCredential($effectiveKeySecret),
        ];
    }

    public function clearCache(): void
    {
        Cache::forget(Setting::CACHE_KEY);
    }

    private function decryptSecretKey(string $key): ?string
    {
        $encrypted = Setting::query()->where('key', $key)->value('value');
        if (! is_string($encrypted) || $encrypted === '') {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }
    }

    private function maskCredential(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', max(8, $len - 4)).substr($value, -4);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    private function enrichPublicUrls(array $settings): array
    {
        $settings['site_logo_url'] = ! empty($settings['site_logo'])
            ? Storage::disk('public')->url((string) $settings['site_logo'])
            : null;

        $settings['site_favicon_url'] = ! empty($settings['site_favicon'])
            ? Storage::disk('public')->url((string) $settings['site_favicon'])
            : null;

        $settings['og_image_url'] = ! empty($settings['og_image'])
            ? Storage::disk('public')->url((string) $settings['og_image'])
            : null;

        return $settings;
    }
}
