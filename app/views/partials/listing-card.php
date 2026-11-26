<?php
$price = $listing['price'] !== null ? money((float) $listing['price'], (string) $listing['currency']) : 'Price on request';
$isNew = $listing['published_at'] && strtotime((string) $listing['published_at']) > time() - 14 * 86400;
$sellerName = $listing['company_name'] ?: $listing['seller_name'];
?>
<article class="listing-card">
    <div class="listing-card__media">
        <a href="<?= e(listing_url($listing)) ?>" tabindex="-1" aria-hidden="true">
            <?php if (!empty($listing['image'])): ?>
                <img src="<?= e($listing['image']) ?>" alt="<?= e($listing['title']) ?>" loading="lazy">
            <?php else: ?>
                <span class="listing-card__placeholder"><?= icon('truck') ?></span>
            <?php endif; ?>
        </a>
        <div class="listing-card__badges">
            <?php if ($listing['is_featured']): ?><span class="badge badge--accent">Featured</span><?php endif; ?>
            <?php if (($listing['verification_status'] ?? '') === 'approved'): ?><span class="badge badge--green"><?= icon('shield') ?> Verified seller</span><?php endif; ?>
            <?php if ($isNew): ?><span class="badge badge--navy">New listing</span><?php endif; ?>
            <?php if ($listing['is_price_reduced']): ?><span class="badge badge--blue">Price reduced</span><?php endif; ?>
            <?php if (!empty($listing['is_sample'])): ?><span class="badge badge--grey">Sample data</span><?php endif; ?>
        </div>
        <?php if (!empty($listing['image_count']) && (int) $listing['image_count'] > 1): ?>
            <span class="listing-card__count"><?= icon('image') ?> <?= (int) $listing['image_count'] ?></span>
        <?php endif; ?>
    </div>

    <div class="listing-card__body">
        <p class="listing-card__cat"><?= e($listing['category_name']) ?></p>
        <h3 class="listing-card__title"><a href="<?= e(listing_url($listing)) ?>"><?= e($listing['title']) ?></a></h3>

        <ul class="chip-row">
            <li><?= (int) $listing['production_year'] ?></li>
            <?php if ($listing['mileage'] !== null): ?><li><?= num($listing['mileage']) ?> km</li><?php endif; ?>
            <?php if ($listing['power_hp'] !== null): ?><li><?= num($listing['power_hp']) ?> HP</li><?php endif; ?>
            <?php if ($listing['gearbox']): ?><li><?= e(gearbox_types()[$listing['gearbox']] ?? ucfirst((string) $listing['gearbox'])) ?></li><?php endif; ?>
            <?php if ($listing['axle_configuration']): ?><li><?= e($listing['axle_configuration']) ?></li><?php endif; ?>
        </ul>

        <p class="listing-card__price">
            <?= e($price) ?>
            <?php if ($listing['price_negotiable']): ?><span class="listing-card__negotiable">Negotiable</span><?php endif; ?>
        </p>

        <div class="listing-card__meta">
            <span><?= icon('pin') ?> <?= e($listing['country_name'] ?? '—') ?></span>
            <span><?= e($sellerName) ?></span>
            <span><?= e(date_short($listing['published_at'])) ?></span>
        </div>

        <div class="listing-card__actions">
            <a class="btn btn-navy btn-sm" href="<?= e(listing_url($listing)) ?>">View details</a>
            <form method="post" action="/favorites/toggle" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                <button class="icon-btn icon-btn--outline" type="submit" title="Save to favourites" aria-label="Save <?= e($listing['title']) ?> to favourites"><?= icon('heart') ?></button>
            </form>
            <form method="post" action="/compare/add" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                <button class="icon-btn icon-btn--outline" type="submit" title="Add to comparison" aria-label="Add <?= e($listing['title']) ?> to comparison"><?= icon('compare') ?></button>
            </form>
        </div>
    </div>
</article>
