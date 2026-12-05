<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\WebsiteSettingsService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
        ]);

        $groups = [
            'general' => [
                'site_name', 'site_logo', 'site_favicon', 'site_tagline', 'site_description',
                'contact_email', 'phone_number', 'whatsapp_number', 'address', 'copyright_text',
            ],
            'store' => [
                'store_name', 'store_email', 'store_phone', 'store_address',
                'store_city', 'store_state', 'store_country', 'store_pincode',
            ],
            'delivery' => [
                'delivery_enabled', 'delivery_charge', 'free_delivery_min_amount',
                'min_order_amount', 'estimated_delivery_time', 'currency_symbol',
            ],
            'social' => [
                'facebook_url', 'instagram_url', 'youtube_url', 'whatsapp_url',
            ],
            'payment' => [
                'cod_enabled', 'razorpay_enabled',
            ],
            'seo' => [
                'meta_title', 'meta_description', 'meta_keywords', 'website_url', 'og_image',
            ],
        ];

        $defaults = WebsiteSettingsService::defaults();

        foreach ($groups as $group => $keys) {
            foreach ($keys as $key) {
                if (! array_key_exists($key, $defaults)) {
                    continue;
                }

                Setting::query()->firstOrCreate(
                    ['key' => $key],
                    ['value' => $defaults[$key], 'group' => $group]
                );
            }
        }
    }
}
