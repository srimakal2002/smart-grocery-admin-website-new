<?php

namespace App\Providers;

use App\Services\WebsiteSettingsService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer(['store.*', 'admin.layouts.*', 'components.store.*'], function ($view): void {
            $view->with('siteSettings', app(WebsiteSettingsService::class)->getPublicSettings());
        });
    }
}
