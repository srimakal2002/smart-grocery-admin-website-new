<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDeliverySettingsRequest;
use App\Http\Requests\Admin\UpdateGeneralSettingsRequest;
use App\Http\Requests\Admin\UpdatePaymentSettingsRequest;
use App\Http\Requests\Admin\UpdateSeoSettingsRequest;
use App\Http\Requests\Admin\UpdateSocialSettingsRequest;
use App\Http\Requests\Admin\UpdateStoreSettingsRequest;
use App\Services\WebsiteSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    private const SECTIONS = ['general', 'store', 'delivery', 'social', 'payment', 'seo'];

    public function index(Request $request, WebsiteSettingsService $settingsService): View
    {
        $activeSection = (string) $request->query('section', 'general');
        if (! in_array($activeSection, self::SECTIONS, true)) {
            $activeSection = 'general';
        }

        return view('admin.settings.index', [
            'settings' => $settingsService->getPublicSettings(),
            'paymentCredentials' => $settingsService->getPaymentCredentialStatus(),
            'activeSection' => $activeSection,
        ]);
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();
        $currentSettings = $settingsService->getPublicSettings();
        $uploadedPaths = [];

        try {
            $logoPath = $currentSettings['site_logo'] ?? null;
            if (! empty($validated['remove_logo'])) {
                $this->deletePublicFile($logoPath);
                $logoPath = null;
            }
            if ($request->hasFile('site_logo')) {
                $newLogo = $this->storePublicFile($request->file('site_logo'), 'settings');
                $uploadedPaths[] = $newLogo;
                if ($logoPath && $logoPath !== $newLogo) {
                    $this->deletePublicFile($logoPath);
                }
                $logoPath = $newLogo;
            }

            $faviconPath = $currentSettings['site_favicon'] ?? null;
            if (! empty($validated['remove_favicon'])) {
                $this->deletePublicFile($faviconPath);
                $faviconPath = null;
            }
            if ($request->hasFile('site_favicon')) {
                $newFavicon = $this->storePublicFile($request->file('site_favicon'), 'settings');
                $uploadedPaths[] = $newFavicon;
                if ($faviconPath && $faviconPath !== $newFavicon) {
                    $this->deletePublicFile($faviconPath);
                }
                $faviconPath = $newFavicon;
            }

            $settingsService->updateGroup('general', [
                'site_name' => $validated['site_name'],
                'site_tagline' => $validated['site_tagline'] ?? '',
                'site_description' => $validated['site_description'] ?? '',
                'contact_email' => $validated['contact_email'],
                'phone_number' => $validated['phone_number'],
                'whatsapp_number' => $validated['whatsapp_number'] ?? '',
                'address' => $validated['address'],
                'copyright_text' => $validated['copyright_text'] ?? '',
                'site_logo' => $logoPath,
                'site_favicon' => $faviconPath,
            ]);

            return redirect()->route('admin.settings.index', ['section' => 'general'])
                ->with('success', 'General website settings updated successfully.');
        } catch (Throwable) {
            foreach ($uploadedPaths as $path) {
                $this->deletePublicFile($path);
            }

            return redirect()->route('admin.settings.index', ['section' => 'general'])
                ->withInput()
                ->with('error', 'Failed to update general settings. Please try again.');
        }
    }

    public function updateStore(UpdateStoreSettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();

        $settingsService->updateGroup('store', [
            'store_name' => $validated['store_name'],
            'store_email' => $validated['store_email'],
            'store_phone' => $validated['store_phone'],
            'store_address' => $validated['store_address'],
            'store_city' => $validated['store_city'],
            'store_state' => $validated['store_state'],
            'store_country' => $validated['store_country'],
            'store_pincode' => $validated['store_pincode'],
        ]);

        return redirect()->route('admin.settings.index', ['section' => 'store'])
            ->with('success', 'Store information updated successfully.');
    }

    public function updateDelivery(UpdateDeliverySettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();

        $settingsService->updateGroup('delivery', [
            'delivery_enabled' => $validated['delivery_enabled'] ? '1' : '0',
            'delivery_charge' => number_format((float) $validated['delivery_charge'], 2, '.', ''),
            'free_delivery_min_amount' => number_format((float) $validated['free_delivery_min_amount'], 2, '.', ''),
            'min_order_amount' => number_format((float) $validated['min_order_amount'], 2, '.', ''),
            'estimated_delivery_time' => $validated['estimated_delivery_time'] ?? '',
            'currency_symbol' => $validated['currency_symbol'],
        ]);

        return redirect()->route('admin.settings.index', ['section' => 'delivery'])
            ->with('success', 'Delivery settings updated successfully.');
    }

    public function updateSocial(UpdateSocialSettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();

        $settingsService->updateGroup('social', [
            'facebook_url' => $validated['facebook_url'] ?? '',
            'instagram_url' => $validated['instagram_url'] ?? '',
            'youtube_url' => $validated['youtube_url'] ?? '',
            'whatsapp_url' => $validated['whatsapp_url'] ?? '',
        ]);

        return redirect()->route('admin.settings.index', ['section' => 'social'])
            ->with('success', 'Social media links updated successfully.');
    }

    public function updatePayment(UpdatePaymentSettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();

        $settingsService->updateGroup('payment', [
            'cod_enabled' => $validated['cod_enabled'] ? '1' : '0',
            'razorpay_enabled' => $validated['razorpay_enabled'] ? '1' : '0',
        ]);

        $settingsService->updateRazorpayCredentials(
            keyId: $validated['razorpay_key_id'] ?? null,
            keySecret: $validated['razorpay_key_secret'] ?? null,
            clearKeyId: (bool) ($validated['clear_razorpay_key_id'] ?? false),
            clearKeySecret: (bool) ($validated['clear_razorpay_key_secret'] ?? false),
        );

        return redirect()->route('admin.settings.index', ['section' => 'payment'])
            ->with('success', 'Payment gateway settings saved securely.');
    }

    public function updateSeo(UpdateSeoSettingsRequest $request, WebsiteSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validated();
        $currentSettings = $settingsService->getPublicSettings();
        $uploadedPaths = [];

        try {
            $ogImagePath = $currentSettings['og_image'] ?? null;
            if (! empty($validated['remove_og_image'])) {
                $this->deletePublicFile($ogImagePath);
                $ogImagePath = null;
            }
            if ($request->hasFile('og_image')) {
                $newOg = $this->storePublicFile($request->file('og_image'), 'settings');
                $uploadedPaths[] = $newOg;
                if ($ogImagePath && $ogImagePath !== $newOg) {
                    $this->deletePublicFile($ogImagePath);
                }
                $ogImagePath = $newOg;
            }

            $settingsService->updateGroup('seo', [
                'meta_title' => $validated['meta_title'],
                'meta_description' => $validated['meta_description'] ?? '',
                'meta_keywords' => $validated['meta_keywords'] ?? '',
                'website_url' => $validated['website_url'] ?? '',
                'og_image' => $ogImagePath,
            ]);

            return redirect()->route('admin.settings.index', ['section' => 'seo'])
                ->with('success', 'SEO settings updated successfully.');
        } catch (Throwable) {
            foreach ($uploadedPaths as $path) {
                $this->deletePublicFile($path);
            }

            return redirect()->route('admin.settings.index', ['section' => 'seo'])
                ->withInput()
                ->with('error', 'Failed to update SEO settings. Please try again.');
        }
    }

    private function storePublicFile(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
