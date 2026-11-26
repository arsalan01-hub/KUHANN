<div class="admin-head">
    <div>
        <h1>Administration overview</h1>
        <p>Marketplace activity at a glance. Every moderation action is recorded in the audit log.</p>
    </div>
    <a class="btn btn-outline btn-sm" href="/admin/listings?status=pending"><?= icon('clock') ?> Review pending listings</a>
</div>

<div class="stat-grid" style="margin-bottom:18px;">
    <div class="stat-card"><span class="stat-card__label">Total listings</span><span class="stat-card__value"><?= (int) $stats['total_listings'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Active listings</span><span class="stat-card__value"><?= (int) $stats['active_listings'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Pending review</span><span class="stat-card__value"><?= (int) $stats['pending_listings'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Sold listings</span><span class="stat-card__value"><?= (int) $stats['sold_listings'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Sellers</span><span class="stat-card__value"><?= (int) $stats['sellers'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Verified sellers</span><span class="stat-card__value"><?= (int) $stats['verified_sellers'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Buyers</span><span class="stat-card__value"><?= (int) $stats['buyers'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Staff accounts</span><span class="stat-card__value"><?= (int) $stats['staff_users'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Inquiries</span><span class="stat-card__value"><?= (int) $stats['inquiries'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Messages</span><span class="stat-card__value"><?= (int) $stats['messages'] ?></span></div>
    <div class="stat-card"><span class="stat-card__label">Open reports</span><span class="stat-card__value"><?= (int) $stats['open_reports'] ?></span></div>
</div>

<div class="admin-grid">
    <section class="panel">
        <div class="panel__head">
            <h2>Awaiting review</h2>
            <a class="section__link" href="/admin/listings?status=pending">All pending <?= icon('arrow') ?></a>
        </div>
        <?php if ($pendingListings): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Listing</th><th>Seller</th><th>Price</th><th>Submitted</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($pendingListings as $item): ?>
                            <tr>
                                <td><?= e($item['title']) ?></td>
                                <td class="muted small"><?= e($item['company_name'] ?: $item['seller_name']) ?></td>
                                <td class="nowrap"><?= e($item['price'] !== null ? money((float) $item['price'], (string) $item['currency']) : '—') ?></td>
                                <td class="muted small nowrap"><?= e(time_ago($item['created_at'])) ?></td>
                                <td><a class="btn btn-outline btn-sm" href="/admin/listings/<?= (int) $item['id'] ?>">Review</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted" style="margin:0;">No listings are waiting for review.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel__head">
            <h2>Recent activity</h2>
            <a class="section__link" href="/admin/audit-logs">Audit log <?= icon('arrow') ?></a>
        </div>
        <?php if ($recent): ?>
            <?php foreach ($recent as $entry): ?>
                <div class="audit-row">
                    <div style="flex:1;">
                        <strong><?= e($entry['action']) ?></strong>
                        <div class="muted small">
                            <?= e($entry['user_name'] ?? 'System') ?>
                            <?php if (!empty($entry['entity_type'])): ?>
                                &middot; <?= e((string) $entry['entity_type']) ?><?= !empty($entry['entity_id']) ? ' #' . (int) $entry['entity_id'] : '' ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <time><?= e(time_ago($entry['created_at'])) ?></time>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="muted" style="margin:0;">No activity recorded yet.</p>
        <?php endif; ?>
    </section>
</div>
