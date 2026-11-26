<?php
$navPath = request_path();
$navItems = [
    ['/dashboard', 'Overview', 'grid'],
    ['/dashboard/listings', 'My listings', 'list'],
    ['/dashboard/listings/create', 'Add new vehicle', 'plus'],
    ['/dashboard/inquiries', 'Inquiries', 'mail'],
    ['/messages', 'Messages', 'message'],
    ['/notifications', 'Notifications', 'bell'],
    ['/dashboard/profile', 'Company profile', 'settings'],
];
?>
<nav class="dash-nav" aria-label="Seller navigation">
    <p class="dash-nav__title">Seller dashboard</p>
    <?php foreach ($navItems as [$href, $label, $iconName]): ?>
        <a href="<?= e($href) ?>" class="<?= $navPath === $href ? 'is-active' : '' ?>"><?= icon($iconName) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
