@extends('admin.layouts.app')

@section('title', 'Website Settings')
@section('page_title', 'Website Settings')
@section('page_subtitle', 'Configure branding, store address, delivery rules, social links, payments, and SEO')

@section('content')
    @php
        $tabs = [
            'general' => ['label' => 'General Settings', 'icon' => 'bi-sliders', 'desc' => 'Branding, logo & contact'],
            'store' => ['label' => 'Store Information', 'icon' => 'bi-shop', 'desc' => 'Store address & location'],
            'delivery' => ['label' => 'Delivery Settings', 'icon' => 'bi-truck', 'desc' => 'Fees, minimums & ETA'],
            'social' => ['label' => 'Social Media', 'icon' => 'bi-share', 'desc' => 'Facebook, Instagram & more'],
            'payment' => ['label' => 'Payment Settings', 'icon' => 'bi-credit-card-2-front', 'desc' => 'COD & Razorpay keys'],
            'seo' => ['label' => 'SEO Settings', 'icon' => 'bi-globe2', 'desc' => 'Meta tags & Open Graph'],
        ];
    @endphp

    <div class="row g-4">
        <div class="col-12 col-lg-3">
            <div class="card card-clean p-2">
                <div class="nav flex-column nav-pills gap-1" id="settingsTabNav" role="tablist">
                    @foreach ($tabs as $key => $tab)
                        <a href="{{ route('admin.settings.index', ['section' => $key]) }}"
                           class="nav-link d-flex align-items-center gap-3 px-3 py-2 rounded-3 {{ $activeSection === $key ? 'bg-success text-white shadow-sm' : 'text-dark' }}">
                            <i class="bi {{ $tab['icon'] }} fs-5"></i>
                            <div class="text-start">
                                <div class="fw-semibold small">{{ $tab['label'] }}</div>
                                <div class="{{ $activeSection === $key ? 'text-white-50' : 'text-muted' }}" style="font-size: 0.72rem;">
                                    {{ $tab['desc'] }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-9">
            @switch($activeSection)
                @case('store')
                    @include('admin.settings.partials.store')
                    @break
                @case('delivery')
                    @include('admin.settings.partials.delivery')
                    @break
                @case('social')
                    @include('admin.settings.partials.social')
                    @break
                @case('payment')
                    @include('admin.settings.partials.payment')
                    @break
                @case('seo')
                    @include('admin.settings.partials.seo')
                    @break
                @default
                    @include('admin.settings.partials.general')
            @endswitch
        </div>
    </div>
@endsection
