<?php
$tabs = [
    '' => 'All',
    'draft' => 'Drafts',
    'pending' => 'Pending',
    'published' => 'Published',
    'rejected' => 'Rejected',
    'reserved' => 'Reserved',
    'sold' => 'Sold',
];
?>
<div class="container">
    <div class="dash">
        <?php partial('seller-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>My listings</h1>
                    <p>Create, edit and track the status of every vehicle you publish.</p>
                </div>
                <a class="btn btn-primary btn-sm" href="/dashboard/listings/create"><?= icon('plus') ?> Add vehicle</a>
            </div>

            <div class="tabs">
                <?php foreach ($tabs as $key => $label): ?>
                    <a href="/dashboard/listings<?= $key ? '?status=' . e($key) : '' ?>" class="<?= $status === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if ($items): ?>
                <div class="panel" style="padding:0; overflow:hidden;">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Category</th>
                                    <th>Status</th>
                                    <th>Price</th>
                                    <th>Views</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:10px; min-width:200px;">
                                                <?php if (!empty($item['image'])): ?>
                                                    <img class="table__media" src="<?= e($item['image']) ?>" alt="">
                                                <?php else: ?>
                                                    <span class="table__media" style="display:inline-block;"></span>
                                                <?php endif; ?>
                                                <div>
                                                    <strong style="font-size:.86rem;"><?= e($item['title']) ?></strong>
                                                    <div class="muted small"><?= e($item['brand_name']) ?><?= $item['model_name'] ? ' ' . e($item['model_name']) : '' ?> &middot; <?= (int) $item['production_year'] ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="muted small"><?= e($item['category_name']) ?></td>
                                        <td><span class="badge <?= e(status_badge((string) $item['status'])) ?>"><?= e(status_label((string) $item['status'])) ?></span></td>
                                        <td class="nowrap"><?= e($item['price'] !== null ? money((float) $item['price'], (string) $item['currency']) : '—') ?></td>
                                        <td><?= (int) $item['views'] ?></td>
                                        <td class="muted small nowrap"><?= e(date_short($item['created_at'])) ?></td>
                                        <td>
                                            <div class="table__actions">
                                                <a class="btn btn-outline btn-sm" href="/dashboard/listings/<?= (int) $item['id'] ?>/edit">Edit</a>
                                                <?php if ($item['status'] === 'published'): ?>
                                                    <a class="btn btn-ghost btn-sm" href="/vehicle/<?= (int) $item['id'] ?>-<?= e($item['slug']) ?>" target="_blank" rel="noopener">View</a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No listings in this view</h2>
                    <p>Create a vehicle listing to start selling on KUHANN.</p>
                    <a class="btn btn-navy" href="/dashboard/listings/create">Add vehicle</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
