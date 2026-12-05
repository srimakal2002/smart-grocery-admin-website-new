@props([
    'siteSettings' => [],
    'pageTitle' => null,
])

@php
    $siteName = $siteSettings['site_name'] ?? config('app.name', 'FreshMart Smart Grocery');
    $metaTitle = $siteSettings['meta_title'] ?: $siteName;
    $resolvedTitle = filled($pageTitle) ? trim($pageTitle) . ' - ' . $siteName : $metaTitle;
    $metaDescription = $siteSettings['meta_description'] ?? '';
    $metaKeywords = $siteSettings['meta_keywords'] ?? '';
    $websiteUrl = $siteSettings['website_url'] ?? url('/');
    $faviconUrl = $siteSettings['site_favicon_url'] ?? null;
    $ogImageUrl = $siteSettings['og_image_url'] ?? ($siteSettings['site_logo_url'] ?? null);
@endphp

<title>{{ $resolvedTitle }}</title>
@if (filled($metaDescription))
    <meta name="description" content="{{ $metaDescription }}">
@endif
@if (filled($metaKeywords))
    <meta name="keywords" content="{{ $metaKeywords }}">
@endif
@if (filled($websiteUrl))
    <link rel="canonical" href="{{ $websiteUrl }}">
@endif
@if (filled($faviconUrl))
    <link rel="icon" href="{{ $faviconUrl }}">
@endif

<meta property="og:type" content="website">
<meta property="og:title" content="{{ $metaTitle }}">
@if (filled($metaDescription))
    <meta property="og:description" content="{{ $metaDescription }}">
@endif
@if (filled($websiteUrl))
    <meta property="og:url" content="{{ $websiteUrl }}">
@endif
@if (filled($ogImageUrl))
    <meta property="og:image" content="{{ $ogImageUrl }}">
@endif
