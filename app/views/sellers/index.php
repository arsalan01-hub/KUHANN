<?php
$groupLabels = ['dealer' => 'Dealer', 'company' => 'Company', 'private' => 'Private seller'];
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Sellers</span></nav>
    <div class="page-head">
        <h1>Verified sellers</h1>
        <p>Dealers, companies and private sellers whose accounts were reviewed by the KUHANN team.</p>
    </div>

    <form method="get" action="/sellers" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:24px;">
        <label class="field" style="margin:0; flex:1; min-width:220px;">
            <span class="field__label">Search sellers</span>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Company, contact name or city">
        </label>
        <button class="btn btn-navy" type="submit"><?= icon('search') ?> Search</button>
        <?php if ($q !== ''): ?><a class="btn btn-ghost" href="/sellers">Clear</a><?php endif; ?>
    </form>

    <p class="results__count" style="margin-bottom:16px;"><strong><?= (int) $total ?></strong> verified sellers</p>

    <?php if ($sellers): ?>
        <div class="seller-grid" style="grid-template-columns: repeat(3, minmax(0,1fr)); margin-bottom:32px;">
            <?php foreach ($sellers as $seller): ?>
                <a class="seller-card" href="/seller/<?= (int) $seller['id'] ?>">
                    <span class="seller-card__avatar">
                        <?php if (!empty($seller['logo'])): ?>
                            <img src="<?= e($seller['logo']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                        <?php else: ?>
                            <?= e(initials($seller['company_name'] ?: $seller['full_name'])) ?>
                        <?php endif; ?>
                    </span>
                    <span class="seller-card__body">
                        <strong><?= e($seller['company_name'] ?: $seller['full_name']) ?></strong>
                        <span class="seller-card__meta"><?= e($groupLabels[$seller['seller_type']] ?? ucfirst((string) $seller['seller_type'])) ?> &middot; <?= e($seller['country_name'] ?? '—') ?></span>
                        <span class="seller-card__meta"><?= (int) $seller['active_listings'] ?> active listings</span>
                        <span class="badge badge--green" style="align-self:flex-start; margin-top:4px;"><?= icon('shield') ?> Verified</span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php partial('pagination', ['page' => $page, 'pages' => $pages]); ?>
    <?php else: ?>
        <div class="empty-state" style="margin-bottom:48px;">
            <h2>No sellers found</h2>
            <p>Try a different search term.</p>
        </div>
    <?php endif; ?>
</div>
