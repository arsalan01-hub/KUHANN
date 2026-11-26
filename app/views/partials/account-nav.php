<?php
$navPath = request_path();
$navItems = [
    ['/account', 'Overview', 'grid'],
    ['/account/favorites', 'Favourites', 'heart'],
    ['/account/saved-searches', 'Saved searches', 'search'],
    ['/account/inquiries', 'My inquiries', 'mail'],
    ['/messages', 'Messages', 'message'],
    ['/notifications', 'Notifications', 'bell'],
    ['/account/profile', 'Profile settings', 'settings'],
];
?>
<nav class="dash-nav" aria-label="Account navigation">
    <p class="dash-nav__title">Buyer account</p>
    <?php foreach ($navItems as [$href, $label, $iconName]): ?>
        <a href="<?= e($href) ?>" class="<?= $navPath === $href ? 'is-active' : '' ?>"><?= icon($iconName) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(sell_url()) ?>"><?= icon('plus') ?> Sell a vehicle</a>
</nav>
