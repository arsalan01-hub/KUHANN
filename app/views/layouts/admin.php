<?php
$pageTitle = $pageTitle ?? 'KUHANN administration';
$adminUser = current_user();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="/admin">
                <span class="brand__mark">K</span>
                <span class="brand__text"><strong>KUHANN</strong><small>Administration</small></span>
            </a>
            <div class="header-actions">
                <a class="btn btn-ghost btn-sm" href="/"><?= icon('eye') ?> View marketplace</a>
                <span class="avatar" title="<?= e((string) ($adminUser['full_name'] ?? '')) ?>"><?= e(initials((string) ($adminUser['full_name'] ?? 'K'))) ?></span>
                <form method="post" action="/logout">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline btn-sm" type="submit"><?= icon('logout') ?> Log out</button>
                </form>
            </div>
        </div>
    </header>

    <?php require APP_PATH . '/views/partials/flash.php'; ?>

    <div class="admin-shell">
        <?php partial('admin-nav'); ?>
        <div class="admin-main"><?= $content ?></div>
    </div>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
