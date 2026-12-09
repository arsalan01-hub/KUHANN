<?php
$status = $seller['verification_status'] ?? 'pending';
?>
<div class="container">
    <div class="dash">
        <?php partial('seller-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1><?= e($seller['company_name'] ?? $currentUser['full_name']) ?></h1>
                    <p>Seller dashboard &middot; <?= e(status_label($status)) ?> account</p>
                </div>
                <a class="btn btn-primary btn-sm" href="/dashboard/listings/create"><?= icon('plus') ?> Add vehicle</a>
            </div>

            <?php if ($status === 'pending'): ?>
                <p class="notice"><?= icon('clock') ?> Your company profile is waiting for KUHANN verification. You can prepare and submit listings in the meantime.</p>
            <?php elseif ($status === 'rejected'): ?>
                <p class="notice"><?= icon('flag') ?> Your seller verification was rejected. Review your company profile and contact support.</p>
            <?php elseif ($status === 'suspended'): ?>
                <p class="notice"><?= icon('lock') ?> Your seller account is suspended. Published listings are hidden from the marketplace.</p>
            <?php endif; ?>

            <div class="stat-grid">
                <div class="stat-card">
                    <span class="stat-card__label">Total listings</span>
                    <span class="stat-card__value"><?= (int) ($counts['total'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Published</span>
                    <span class="stat-card__value"><?= (int) ($counts['published'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Pending review</span>
                    <span class="stat-card__value"><?= (int) ($counts['pending'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Sold</span>
                    <span class="stat-card__value"><?= (int) ($counts['sold'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Drafts</span>
                    <span class="stat-card__value"><?= (int) ($counts['draft'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Listing views</span>
                    <span class="stat-card__value"><?= num($counts['views'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Inquiries</span>
                    <span class="stat-card__value"><?= (int) ($counts['inquiries'] ?? 0) ?></span>
                </div>
                <div class="stat-card">
                    <span class="stat-card__label">Verification</span>
                    <span class="stat-card__value" style="font-size:1.1rem;"><?= e(status_label($status)) ?></span>
                </div>
            </div>

            <section class="panel">
                <div class="panel__head">
                    <h2>Recent listings</h2>
                    <a class="section__link" href="/dashboard/listings">All listings <?= icon('arrow') ?></a>
                </div>
                <?php if ($recentListings): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Vehicle</th><th>Status</th><th>Price</th><th>Views</th><th></th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentListings as $item): ?>
                                    <tr>
                                        <td style="display:flex; align-items:center; gap:10px;">
                                            <?php if (!empty($item['image'])): ?>
                                                <img class="table__media" src="<?= e($item['image']) ?>" alt="">
                                            <?php else: ?>
                                                <span class="table__media" style="display:inline-block;"></span>
                                            <?php endif; ?>
                                            <span><?= e($item['title']) ?></span>
                                        </td>
                                        <td><span class="badge <?= e(status_badge((string) $item['status'])) ?>"><?= e(status_label((string) $item['status'])) ?></span></td>
                                        <td><?= e($item['price'] !== null ? money((float) $item['price'], (string) $item['currency']) : '—') ?></td>
                                        <td><?= (int) $item['views'] ?></td>
                                        <td><a class="btn btn-outline btn-sm" href="/dashboard/listings/<?= (int) $item['id'] ?>/edit">Edit</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No listings yet. <a href="/dashboard/listings/create">Create your first listing</a>.</p>
                <?php endif; ?>
            </section>

            <section class="panel">
                <div class="panel__head">
                    <h2>Recent inquiries</h2>
                    <a class="section__link" href="/dashboard/inquiries">All inquiries <?= icon('arrow') ?></a>
                </div>
                <?php if ($inquiries): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Vehicle</th><th>From</th><th>Message</th><th>Status</th><th>Received</th></tr></thead>
                            <tbody>
                                <?php foreach ($inquiries as $inquiry): ?>
                                    <tr>
                                        <td><?= e($inquiry['title']) ?></td>
                                        <td><?= e($inquiry['name']) ?></td>
                                        <td class="muted small"><?= e(mb_substr((string) $inquiry['message'], 0, 90)) ?></td>
                                        <td><span class="badge <?= e(status_badge((string) $inquiry['status'])) ?>"><?= e(status_label((string) $inquiry['status'])) ?></span></td>
                                        <td class="muted small"><?= e(time_ago($inquiry['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No inquiries yet. Published listings appear in search results and buyers can contact you from there.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
