<?php
$groupLabels = ['dealer' => 'Dealer', 'company' => 'Company', 'private' => 'Private seller'];
$viewer = current_user();
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="/">Home</a><span>/</span><a href="/sellers">Sellers</a><span>/</span><span><?= e($seller['company_name'] ?: $seller['full_name']) ?></span>
    </nav>

    <div class="panel" style="margin:20px 0 26px; display:flex; gap:20px; flex-wrap:wrap; align-items:flex-start;">
        <span class="seller-box__logo" style="width:76px;height:76px;border-radius:16px;font-size:1.4rem;">
            <?php if (!empty($seller['logo'])): ?>
                <img src="<?= e($seller['logo']) ?>" alt="<?= e($seller['company_name']) ?>">
            <?php else: ?>
                <?= e(initials($seller['company_name'] ?: $seller['full_name'])) ?>
            <?php endif; ?>
        </span>
        <div style="flex:1; min-width:240px;">
            <h1 style="font-size:1.7rem; margin-bottom:6px;"><?= e($seller['company_name'] ?: $seller['full_name']) ?></h1>
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:10px;">
                <span class="badge badge--grey"><?= e($groupLabels[$seller['seller_type']] ?? ucfirst((string) $seller['seller_type'])) ?></span>
                <?php if ($seller['verification_status'] === 'approved'): ?>
                    <span class="badge badge--green"><?= icon('shield') ?> Verified seller</span>
                <?php else: ?>
                    <span class="badge <?= e(status_badge((string) $seller['verification_status'])) ?>"><?= e(status_label((string) $seller['verification_status'])) ?></span>
                <?php endif; ?>
                <span class="muted small"><?= (int) $total ?> published vehicles</span>
            </div>
            <?php if (!empty($seller['description'])): ?>
                <p class="muted" style="margin-bottom:10px;"><?= nl2br(e((string) $seller['description'])) ?></p>
            <?php endif; ?>
            <ul style="display:flex; flex-wrap:wrap; gap:16px; font-size:.85rem; color:var(--muted);">
                <li><?= icon('pin') ?> <?= e(($seller['city'] ? $seller['city'] . ', ' : '') . ($seller['country_name'] ?? '—')) ?></li>
                <li><?= icon('calendar') ?> Member since <?= e(date_short($seller['member_since'])) ?></li>
                <?php if (!empty($seller['website'])): ?>
                    <li><?= icon('arrow') ?> <a href="<?= e($seller['website']) ?>" rel="nofollow noopener" target="_blank"><?= e($seller['website']) ?></a></li>
                <?php endif; ?>
            </ul>
        </div>
        <div style="min-width:210px;">
            <h3 style="font-size:.8rem; text-transform:uppercase; letter-spacing:.1em; color:var(--muted);">Contact</h3>
            <?php if ($viewer): ?>
                <ul style="display:flex; flex-direction:column; gap:6px; font-size:.86rem;">
                    <?php if (!empty($seller['phone'])): ?><li><?= icon('phone') ?> <?= e($seller['phone']) ?></li><?php endif; ?>
                    <?php if (!empty($seller['email'])): ?><li><?= icon('mail') ?> <?= e($seller['email']) ?></li><?php endif; ?>
                </ul>
            <?php else: ?>
                <p class="small muted">Contact details are visible to signed-in marketplace members.</p>
                <a class="btn btn-outline btn-sm" href="/login">Log in to view</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="section__head">
        <div>
            <p class="eyebrow">Inventory</p>
            <h2>Vehicles from this seller</h2>
        </div>
    </div>

    <?php if ($listings): ?>
        <div class="listing-grid listing-grid--3" style="margin-bottom:24px;">
            <?php foreach ($listings as $listing): ?>
                <?php partial('listing-card', ['listing' => $listing]); ?>
            <?php endforeach; ?>
        </div>
        <?php partial('pagination', ['page' => $page, 'pages' => $pages]); ?>
    <?php else: ?>
        <div class="empty-state" style="margin-bottom:48px;">
            <h2>No published vehicles</h2>
            <p>This seller has no public listings at the moment.</p>
        </div>
    <?php endif; ?>
</div>
