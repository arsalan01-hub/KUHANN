<?php
$pageTitle = $pageTitle ?? 'KUHANN — International Heavy Vehicle Marketplace';
$metaDescription = $metaDescription ?? setting('seo.home_description', 'Buy and sell trucks, trailers and commercial vehicles on KUHANN.');
$canonical = $canonical ?? null;
$bodyClass = $bodyClass ?? '';
$ogImage = $ogImage ?? null;
$ogType = $ogType ?? 'website';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
    <meta property="og:site_name" content="KUHANN">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <?php if ($ogImage): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
    <?php require APP_PATH . '/views/partials/header.php'; ?>
    <?php require APP_PATH . '/views/partials/flash.php'; ?>
    <main id="main"><?= $content ?></main>
    <?php require APP_PATH . '/views/partials/footer.php'; ?>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
