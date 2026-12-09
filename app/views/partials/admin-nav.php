<?php
$adminPath = request_path();
$adminItems = [
    ['/admin', 'Dashboard', 'chart', 'dashboard.view'],
    ['/admin/listings', 'Listings', 'list', 'listings.view'],
    ['/admin/sellers', 'Seller verification', 'shield', 'sellers.verify'],
    ['/admin/users', 'Users', 'users', 'users.manage'],
    ['/admin/reports', 'Reports', 'flag', 'reports.manage'],
    ['/admin/messages', 'Message moderation', 'message', 'messages.moderate'],
    ['/admin/categories', 'Categories', 'grid', 'categories.manage'],
    ['/admin/catalog', 'Brands, models & countries', 'tag', 'brands.manage'],
    ['/admin/content', 'Website content', 'file', 'content.manage'],
    ['/admin/settings', 'Settings', 'settings', 'settings.manage'],
    ['/admin/permissions', 'Roles & permissions', 'lock', 'permissions.manage'],
    ['/admin/audit-logs', 'Audit logs', 'clock', 'audit.view'],
];
?>
<nav class="admin-sidebar" aria-label="Administration">
    <p class="admin-sidebar__title">Administration</p>
    <?php foreach ($adminItems as [$href, $label, $iconName, $permission]): ?>
        <?php if (!can($permission)) { continue; } ?>
        <a href="<?= e($href) ?>" class="<?= $adminPath === $href || ($href !== '/admin' && str_starts_with($adminPath, $href)) ? 'is-active' : '' ?>">
            <?= icon($iconName) ?> <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>
