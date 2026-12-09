<?php
$why = $sections['why'] ?? null;
$how = $sections['how'] ?? null;
$categoryIcons = ['trucks' => 'truck', 'trailers' => 'trailer', 'commercial' => 'van'];
?>
<section class="hero">
    <div class="hero__media" aria-hidden="true">
        <img src="/assets/img/hero-truck.svg" alt="">
    </div>
    <div class="container hero__inner">
        <p class="eyebrow eyebrow--light">International heavy vehicle marketplace</p>
        <h1>Heavy vehicles from sellers who mean business.</h1>
        <p class="hero__lead">
            Trucks, trailers and commercial vehicles published directly by verified dealers,
            companies and private sellers. Search the technical details that matter.
        </p>
        <div class="hero__actions">
            <a class="btn btn-primary btn-lg" href="/trucks"><?= icon('truck') ?> Browse trucks</a>
            <a class="btn btn-ghost-light btn-lg" href="<?= e(sell_url()) ?>">Sell your vehicle</a>
        </div>
        <ul class="hero__proof">
            <li><strong><?= (int) ($stats['listings'] ?? 0) ?></strong> published vehicles</li>
            <li><strong><?= (int) ($stats['sellers'] ?? 0) ?></strong> verified sellers</li>
            <li><strong><?= (int) ($stats['countries'] ?? 0) ?></strong> countries</li>
        </ul>
    </div>
</section>

<div class="container hero__search-wrap">
    <?php partial('search-form', ['filters' => [], 'brands' => $brands, 'countries' => $countries]); ?>
</div>

<section class="section section--tight">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow">Vehicle categories</p>
                <h2>Browse by vehicle type</h2>
            </div>
            <a class="section__link" href="/search">All vehicles <?= icon('arrow') ?></a>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-card" href="/category/<?= e($category['slug']) ?>">
                    <span class="category-card__icon"><?= icon($categoryIcons[$category['nav_group']] ?? 'truck') ?></span>
                    <span class="category-card__name"><?= e($category['name']) ?></span>
                    <span class="category-card__count"><?= (int) $category['listings_count'] ?> listings</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow">Featured vehicles</p>
                <h2>Selected for serious buyers</h2>
                <p class="section__lead">Listings promoted by verified sellers on the KUHANN marketplace.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="/search?featured=1">All featured <?= icon('arrow') ?></a>
        </div>

        <?php if ($featured): ?>
            <div class="listing-grid listing-grid--3">
                <?php foreach ($featured as $listing): ?>
                    <?php partial('listing-card', ['listing' => $listing]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">No published listings yet. New vehicles appear here as soon as moderation approves them.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section section--muted">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow">Latest listings</p>
                <h2>Fresh on the marketplace</h2>
            </div>
            <a class="section__link" href="/search?sort=newest">View all vehicles <?= icon('arrow') ?></a>
        </div>

        <?php if ($latest): ?>
            <div class="listing-grid listing-grid--4">
                <?php foreach ($latest as $listing): ?>
                    <?php partial('listing-card', ['listing' => $listing]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">The marketplace is being prepared. Published vehicles will appear here.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow">Popular brands</p>
                <h2>Brands buyers search for</h2>
            </div>
        </div>
        <div class="brand-grid">
            <?php foreach ($brands as $brand): ?>
                <a class="brand-chip" href="/search?brand=<?= (int) $brand['id'] ?>">
                    <span class="brand-chip__name"><?= e($brand['name']) ?></span>
                    <span class="brand-chip__count"><?= (int) $brand['listings_count'] ?> listings</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--muted">
    <div class="container">
        <div class="section__head">
            <div>
                <p class="eyebrow">Verified sellers</p>
                <h2>Dealers and companies you can talk to</h2>
                <p class="section__lead">Every verified seller was reviewed by the KUHANN team before receiving the verification badge.</p>
            </div>
            <a class="section__link" href="/sellers">Seller directory <?= icon('arrow') ?></a>
        </div>

        <?php if ($sellers): ?>
            <div class="seller-grid">
                <?php foreach ($sellers as $seller): ?>
                    <a class="seller-card" href="/seller/<?= (int) $seller['id'] ?>">
                        <span class="seller-card__avatar"><?= e(initials($seller['company_name'] ?: $seller['full_name'])) ?></span>
                        <span class="seller-card__body">
                            <strong><?= e($seller['company_name'] ?: $seller['full_name']) ?></strong>
                            <span class="seller-card__meta"><?= e(ucfirst((string) $seller['seller_type'])) ?> &middot; <?= e($seller['country_name'] ?? '—') ?></span>
                            <span class="seller-card__meta"><?= (int) $seller['active_listings'] ?> active listings</span>
                        </span>
                        <span class="badge badge--green"><?= icon('shield') ?> Verified</span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="empty-state">Verified seller profiles will appear here once accounts are approved.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container split">
        <article class="info-card">
            <p class="eyebrow">Why KUHANN</p>
            <h2><?= e($why['title'] ?? 'Built for the commercial vehicle trade') ?></h2>
            <p><?= e($why['body'] ?? 'KUHANN is an independent marketplace. Every advertisement is created inside KUHANN by a registered seller, and every published listing passes moderation before it goes live.') ?></p>
            <ul class="check-list">
                <li><?= icon('check') ?> Listings from verified dealers, companies and private sellers</li>
                <li><?= icon('check') ?> Technical specifications normalised across brands</li>
                <li><?= icon('check') ?> Direct messaging and inquiries, no lead resellers</li>
                <li><?= icon('check') ?> Moderation before publication, with full status history</li>
            </ul>
        </article>

        <article class="info-card info-card--accent">
            <p class="eyebrow">How it works</p>
            <h2><?= e($how['title'] ?? 'From listing to deal in three steps') ?></h2>
            <ol class="steps">
                <li><strong>Create your account</strong><span>Register as a dealer, company or private seller.</span></li>
                <li><strong>Publish the vehicle</strong><span>Add technical specifications, photos and your asking price.</span></li>
                <li><strong>Talk to buyers</strong><?= '' ?><span>Receive inquiries and messages directly in your dashboard.</span></li>
            </ol>
        </article>

        <aside class="stats-card">
            <p class="eyebrow eyebrow--light">Business statistics</p>
            <h2>The marketplace in numbers</h2>
            <ul class="stat-list">
                <li><strong><?= (int) ($stats['listings'] ?? 0) ?></strong><span>Published listings</span></li>
                <li><strong><?= (int) ($stats['sellers'] ?? 0) ?></strong><span>Verified sellers</span></li>
                <li><strong><?= (int) ($stats['brands'] ?? 0) ?></strong><span>Vehicle brands</span></li>
                <li><strong><?= (int) ($stats['countries'] ?? 0) ?></strong><span>Countries covered</span></li>
            </ul>
        </article>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-band__inner">
        <div>
            <h2>Ready to list your vehicle?</h2>
            <p>Create a seller account, publish the technical details and reach professional buyers.</p>
        </div>
        <div class="cta-band__actions">
            <a class="btn btn-primary btn-lg" href="<?= e(sell_url()) ?>">Sell your vehicle</a>
            <a class="btn btn-ghost-light btn-lg" href="/contact">Talk to KUHANN</a>
        </div>
    </div>
</section>
