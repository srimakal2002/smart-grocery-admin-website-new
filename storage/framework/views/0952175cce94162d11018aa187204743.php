<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'siteSettings' => [],
    'pageTitle' => null,
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
    'siteSettings' => [],
    'pageTitle' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php
    $siteName = $siteSettings['site_name'] ?? config('app.name', 'FreshMart Smart Grocery');
    $metaTitle = $siteSettings['meta_title'] ?: $siteName;
    $resolvedTitle = filled($pageTitle) ? trim($pageTitle) . ' - ' . $siteName : $metaTitle;
    $metaDescription = $siteSettings['meta_description'] ?? '';
    $metaKeywords = $siteSettings['meta_keywords'] ?? '';
    $websiteUrl = $siteSettings['website_url'] ?? url('/');
    $faviconUrl = $siteSettings['site_favicon_url'] ?? null;
    $ogImageUrl = $siteSettings['og_image_url'] ?? ($siteSettings['site_logo_url'] ?? null);
?>

<title><?php echo e($resolvedTitle); ?></title>
<?php if(filled($metaDescription)): ?>
    <meta name="description" content="<?php echo e($metaDescription); ?>">
<?php endif; ?>
<?php if(filled($metaKeywords)): ?>
    <meta name="keywords" content="<?php echo e($metaKeywords); ?>">
<?php endif; ?>
<?php if(filled($websiteUrl)): ?>
    <link rel="canonical" href="<?php echo e($websiteUrl); ?>">
<?php endif; ?>
<?php if(filled($faviconUrl)): ?>
    <link rel="icon" href="<?php echo e($faviconUrl); ?>">
<?php endif; ?>

<meta property="og:type" content="website">
<meta property="og:title" content="<?php echo e($metaTitle); ?>">
<?php if(filled($metaDescription)): ?>
    <meta property="og:description" content="<?php echo e($metaDescription); ?>">
<?php endif; ?>
<?php if(filled($websiteUrl)): ?>
    <meta property="og:url" content="<?php echo e($websiteUrl); ?>">
<?php endif; ?>
<?php if(filled($ogImageUrl)): ?>
    <meta property="og:image" content="<?php echo e($ogImageUrl); ?>">
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\projects\freshmart-smart-grocery-admin-panel1\resources\views/components/store/seo-meta.blade.php ENDPATH**/ ?>