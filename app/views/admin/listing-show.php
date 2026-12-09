<div class="admin-head">
    <div>
        <h1><?= e($listing['title']) ?></h1>
        <p>Listing KUH-<?= str_pad((string) $listing['id'], 5, '0', STR_PAD_LEFT) ?> &middot; <?= e($listing['category_name']) ?> &middot; <?= e($listing['brand_name']) ?><?= $listing['model_name'] ? ' ' . e($listing['model_name']) : '' ?> &middot; <?= (int) $listing['production_year'] ?></p>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <span class="badge <?= e(status_badge((string) $listing['status'])) ?>"><?= e(status_label((string) $listing['status'])) ?></span>
        <?php if ($listing['status'] === 'published'): ?>
            <a class="btn btn-outline btn-sm" href="/vehicle/<?= (int) $listing['id'] ?>-<?= e($listing['slug']) ?>" target="_blank" rel="noopener">View public page</a>
        <?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="/admin/listings">Back to listings</a>
    </div>
</div>

<div class="admin-grid" style="grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr);">
    <div style="display:flex; flex-direction:column; gap:16px;">
        <section class="panel">
            <div class="panel__head"><h2>Vehicle & pricing</h2></div>
            <dl class="spec-table">
                <div><dt>Seller</dt><dd><?= e($listing['company_name'] ?: $listing['seller_name']) ?></dd></div>
                <div><dt>Price</dt><dd><?= e($listing['price'] !== null ? money((float) $listing['price'], (string) $listing['currency']) : '—') ?></dd></div>
                <div><dt>Condition</dt><dd><?= e(condition_types()[$listing['vehicle_condition']] ?? '—') ?></dd></div>
                <div><dt>Mileage</dt><dd><?= $listing['mileage'] !== null ? num($listing['mileage']) . ' km' : '—' ?></dd></div>
                <div><dt>Location</dt><dd><?= e(($listing['city'] ? $listing['city'] . ', ' : '') . ($listing['country_name'] ?? '—')) ?></dd></div>
                <div><dt>Views</dt><dd><?= (int) $listing['views'] ?></dd></div>
                <div><dt>Published</dt><dd><?= e(date_short($listing['published_at'])) ?></dd></div>
                <div><dt>Created</dt><dd><?= e(date_short($listing['created_at'])) ?></dd></div>
            </dl>
            <?php if (!empty($listing['rejection_reason'])): ?>
                <p class="notice" style="margin-top:14px;"><?= icon('flag') ?> Rejection reason: <?= e((string) $listing['rejection_reason']) ?></p>
            <?php endif; ?>
            <div class="divider"></div>
            <h3>Description</h3>
            <p class="prose small"><?= nl2br(e((string) ($listing['description'] ?? ''))) ?></p>
            <?php if (!empty($listing['contact_name']) || !empty($listing['contact_phone']) || !empty($listing['contact_email'])): ?>
                <div class="divider"></div>
                <h3>Contact provided</h3>
                <p class="small muted">
                    <?= e((string) ($listing['contact_name'] ?? '')) ?>
                    <?= !empty($listing['contact_phone']) ? ' · ' . e((string) $listing['contact_phone']) : '' ?>
                    <?= !empty($listing['contact_email']) ? ' · ' . e((string) $listing['contact_email']) : '' ?>
                </p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel__head"><h2>Photos (<?= count($images) ?>)</h2></div>
            <?php if ($images): ?>
                <div class="image-manager">
                    <?php foreach ($images as $image): ?>
                        <div class="image-manager__item">
                            <img src="<?= e($image['file_path']) ?>" alt="">
                            <?php if ((int) $image['is_primary'] === 1): ?>
                                <div class="image-manager__body"><span class="badge badge--accent">Primary</span></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted" style="margin:0;">No photos uploaded.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel__head"><h2>Status history</h2></div>
            <?php if ($history): ?>
                <?php foreach ($history as $entry): ?>
                    <div class="audit-row">
                        <div style="flex:1;">
                            <strong><?= e(status_label((string) ($entry['from_status'] ?? 'new'))) ?> → <?= e(status_label((string) $entry['to_status'])) ?></strong>
                            <div class="muted small"><?= e((string) ($entry['note'] ?? '')) ?> <?= !empty($entry['actor']) ? '· ' . e((string) $entry['actor']) : '' ?></div>
                        </div>
                        <time><?= e(time_ago($entry['created_at'])) ?></time>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted" style="margin:0;">No status changes recorded.</p>
            <?php endif; ?>
        </section>
    </div>

    <div style="display:flex; flex-direction:column; gap:16px;">
        <section class="panel">
            <div class="panel__head"><h2>Moderation</h2></div>

            <?php if (can('listings.approve')): ?>
                <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action" style="margin-bottom:14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('check') ?> Approve & publish</button>
                </form>

                <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action" style="margin-bottom:14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject">
                    <label class="field">
                        <span class="field__label">Rejection reason</span>
                        <textarea name="reason" rows="2" required placeholder="Explain what the seller must fix."></textarea>
                    </label>
                    <button class="btn btn-danger btn-block" type="submit">Reject listing</button>
                </form>
            <?php endif; ?>

            <?php if (can('listings.edit')): ?>
                <div class="divider"></div>
                <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action" style="margin-bottom:14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <label class="field">
                        <span class="field__label">Change status</span>
                        <select name="status">
                            <?php foreach (['draft', 'pending', 'published', 'rejected', 'reserved', 'sold', 'expired', 'suspended', 'removed'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= $listing['status'] === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button class="btn btn-outline btn-block" type="submit">Update status</button>
                </form>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="suspend">
                        <button class="btn btn-danger btn-sm" type="submit">Suspend</button>
                    </form>
                    <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="restore">
                        <button class="btn btn-outline btn-sm" type="submit">Restore</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (can('listings.feature')): ?>
                <div class="divider"></div>
                <form method="post" action="/admin/listings/<?= (int) $listing['id'] ?>/action">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $listing['is_featured'] ? 'unfeature' : 'feature' ?>">
                    <button class="btn btn-outline btn-block" type="submit"><?= icon('star') ?> <?= $listing['is_featured'] ? 'Remove from featured' : 'Feature this listing' ?></button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</div>
