<div class="admin-head">
    <div>
        <h1>Listings</h1>
        <p><?= (int) $total ?> listings in this view. Approve, reject, suspend or feature vehicle advertisements.</p>
    </div>
</div>

<form method="get" action="/admin/listings" class="panel" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; margin-bottom:16px;">
    <label class="field" style="margin:0; min-width:180px;">
        <span class="field__label">Status</span>
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['draft', 'pending', 'published', 'rejected', 'reserved', 'sold', 'expired', 'suspended', 'removed'] as $option): ?>
                <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field" style="margin:0; flex:1; min-width:200px;">
        <span class="field__label">Search</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Title, seller or company">
    </label>
    <button class="btn btn-navy" type="submit">Filter</button>
    <a class="btn btn-ghost" href="/admin/listings">Reset</a>
</form>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Listing</th><th>Seller</th><th>Category</th><th>Status</th><th>Price</th><th>Created</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="7" class="muted" style="padding:22px;">No listings match this filter.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px; min-width:220px;">
                                <?php if (!empty($item['image'])): ?>
                                    <img class="table__media" src="<?= e($item['image']) ?>" alt="">
                                <?php else: ?>
                                    <span class="table__media" style="display:inline-block;"></span>
                                <?php endif; ?>
                                <div>
                                    <strong style="font-size:.86rem;"><?= e($item['title']) ?></strong>
                                    <div class="muted small">
                                        <?= e($item['brand_name']) ?>
                                        <?php if (!empty($item['is_featured'])): ?><span class="badge badge--accent" style="margin-left:4px;">Featured</span><?php endif; ?>
                                        <?php if (!empty($item['is_sample'])): ?><span class="badge badge--grey" style="margin-left:4px;">Sample</span><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="muted small"><?= e($item['company_name'] ?: $item['seller_name']) ?></td>
                        <td class="muted small"><?= e($item['category_name']) ?></td>
                        <td><span class="badge <?= e(status_badge((string) $item['status'])) ?>"><?= e(status_label((string) $item['status'])) ?></span></td>
                        <td class="nowrap"><?= e($item['price'] !== null ? money((float) $item['price'], (string) $item['currency']) : '—') ?></td>
                        <td class="muted small nowrap"><?= e(date_short($item['created_at'])) ?></td>
                        <td><a class="btn btn-outline btn-sm" href="/admin/listings/<?= (int) $item['id'] ?>">Review</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php partial('pagination', ['page' => $page, 'pages' => $pages]); ?>
