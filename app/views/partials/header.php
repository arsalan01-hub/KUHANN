<?php
$navUser = current_user();
$navCounts = unread_counts();
$navPath = request_path();
?>
<div class="topbar">
    <div class="container topbar__inner">
        <span class="topbar__tagline">Independent marketplace for heavy vehicles, trucks and trailers</span>
        <div class="topbar__links">
            <a href="/sellers">Sellers</a>
            <a href="/about">About us</a>
            <a href="/contact">Contact</a>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="/" aria-label="KUHANN home">
            <span class="brand__mark">K</span>
            <span class="brand__text">
                <strong>KUHANN</strong>
                <small>Heavy vehicle marketplace</small>
            </span>
        </a>

        <nav class="main-nav" id="main-nav" aria-label="Main navigation">
            <a href="/" class="<?= $navPath === '/' ? 'is-active' : '' ?>">Home</a>
            <a href="/trucks" class="<?= $navPath === '/trucks' ? 'is-active' : '' ?>">Trucks</a>
            <a href="/trailers" class="<?= $navPath === '/trailers' ? 'is-active' : '' ?>">Trailers</a>
            <a href="/commercial-vehicles" class="<?= $navPath === '/commercial-vehicles' ? 'is-active' : '' ?>">Commercial vehicles</a>
            <a href="/sellers" class="<?= str_starts_with($navPath, '/seller') ? 'is-active' : '' ?>">Sellers</a>
            <a href="/about" class="<?= $navPath === '/about' ? 'is-active' : '' ?>">About us</a>
            <a href="/contact" class="<?= $navPath === '/contact' ? 'is-active' : '' ?>">Contact</a>
        </nav>

        <div class="header-actions">
            <a class="icon-btn" href="/compare" title="Vehicle comparison">
                <?= icon('compare') ?>
                <span class="icon-btn__count" data-compare-count><?= count(compare_ids()) ?></span>
            </a>

            <?php if ($navUser): ?>
                <a class="icon-btn" href="/account/favorites" title="Favourites"><?= icon('heart') ?></a>
                <a class="icon-btn" href="/messages" title="Messages">
                    <?= icon('message') ?>
                    <?php if ($navCounts['messages'] > 0): ?><span class="icon-btn__count"><?= (int) $navCounts['messages'] ?></span><?php endif; ?>
                </a>
                <a class="icon-btn" href="/notifications" title="Notifications">
                    <?= icon('bell') ?>
                    <?php if ($navCounts['notifications'] > 0): ?><span class="icon-btn__count"><?= (int) $navCounts['notifications'] ?></span><?php endif; ?>
                </a>

                <details class="account-menu">
                    <summary>
                        <span class="avatar"><?= e(initials($navUser['full_name'])) ?></span>
                        <span class="account-menu__name"><?= e($navUser['full_name']) ?></span>
                    </summary>
                    <div class="account-menu__panel">
                        <p class="account-menu__role"><?= e(status_label($navUser['role'])) ?></p>
                        <?php if ($navUser['role'] === 'seller'): ?>
                            <a href="/dashboard">Seller dashboard</a>
                        <?php elseif (in_array($navUser['role'], ['superadmin', 'admin', 'manager', 'staff'], true)): ?>
                            <a href="/admin">Administration</a>
                        <?php endif; ?>
                        <a href="/account">My account</a>
                        <a href="/account/favorites">Favourites</a>
                        <a href="/account/saved-searches">Saved searches</a>
                        <a href="/messages">Messages</a>
                        <a href="/notifications">Notifications</a>
                        <a href="/account/profile">Profile settings</a>
                        <form method="post" action="/logout"><?= csrf_field() ?>
                            <button type="submit" class="account-menu__logout">Log out</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="/login">Log in</a>
                <a class="btn btn-outline btn-sm" href="/register">Register</a>
            <?php endif; ?>

            <a class="btn btn-primary btn-sm header-actions__sell" href="<?= e(sell_url()) ?>"><?= icon('plus') ?> Sell your vehicle</a>
            <button class="icon-btn nav-toggle" type="button" data-nav-toggle aria-label="Open menu" aria-expanded="false"><?= icon('menu') ?></button>
        </div>
    </div>
</header>
