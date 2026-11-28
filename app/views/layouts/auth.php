<?php
$pageTitle = $pageTitle ?? 'KUHANN';
$metaDescription = $metaDescription ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <aside class="auth-aside">
            <a class="brand brand--light" href="/">
                <span class="brand__mark">K</span>
                <span class="brand__text"><strong>KUHANN</strong><small>Heavy vehicle marketplace</small></span>
            </a>
            <div class="auth-aside__copy">
                <h1>The marketplace for heavy vehicles.</h1>
                <p>Trucks, trailers and commercial vehicles from verified dealers, companies and private sellers.</p>
                <ul class="auth-points">
                    <li><?= icon('shield') ?> Verified seller profiles</li>
                    <li><?= icon('tune') ?> Technical search filters built for the trade</li>
                    <li><?= icon('message') ?> Direct buyer and seller messaging</li>
                </ul>
            </div>
            <p class="auth-aside__foot">Independent marketplace &middot; Every listing created on KUHANN</p>
        </aside>
        <div class="auth-main">
            <div class="auth-main__inner">
                <a class="auth-back" href="/"><?= icon('arrow') ?> Back to marketplace</a>
                <?php require APP_PATH . '/views/partials/flash.php'; ?>
                <?= $content ?>
            </div>
        </div>
    </div>
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
