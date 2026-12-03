<?php
$images = $images ?? [];
$primary = $images[0]['file_path'] ?? ($listing['image'] ?? null);
$price = $listing['price'] !== null ? money((float) $listing['price'], (string) $listing['currency']) : 'Price on request';
$specRows = vehicle_spec_rows($listing);
$sellerName = $listing['company_name'] ?: $listing['seller_name'];
$isOwner = current_user() && (int) current_user()['id'] === (int) $listing['seller_id'];
$groupLabel = ['trucks' => 'Trucks', 'trailers' => 'Trailers', 'commercial' => 'Commercial vehicles'][$listing['nav_group']] ?? 'Vehicles';
$groupUrl = ['trucks' => '/trucks', 'trailers' => '/trailers', 'commercial' => '/commercial-vehicles'][$listing['nav_group']] ?? '/search';
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="/">Home</a><span>/</span>
        <a href="<?= e($groupUrl) ?>"><?= e($groupLabel) ?></a><span>/</span>
        <a href="/category/<?= e($listing['category_slug']) ?>"><?= e($listing['category_name']) ?></a><span>/</span>
        <span><?= e($listing['title']) ?></span>
    </nav>

    <div class="detail">
        <div class="detail__main">
            <div class="gallery">
                <div class="gallery__main" data-gallery-main>
                    <?php if ($primary): ?>
                        <img src="<?= e($primary) ?>" alt="<?= e($listing['title']) ?>" data-lightbox="<?= e($primary) ?>">
                    <?php else: ?>
                        <span class="listing-card__placeholder"><?= icon('truck') ?></span>
                    <?php endif; ?>
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery__thumbs">
                        <?php foreach ($images as $index => $image): ?>
                            <button type="button" class="gallery__thumb <?= $index === 0 ? 'is-active' : '' ?>"
                                    data-gallery-thumb data-full="<?= e($image['file_path']) ?>"
                                    aria-label="View photo <?= $index + 1 ?>">
                                <img src="<?= e($image['file_path']) ?>" alt="" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="detail-section">
                <p class="eyebrow"><?= e($listing['category_name']) ?></p>
                <h1 class="detail-title"><?= e($listing['title']) ?></h1>
                <p class="muted small" style="margin:8px 0 0;">
                    Listing KUH-<?= str_pad((string) $listing['id'], 5, '0', STR_PAD_LEFT) ?>
                    &middot; Published <?= e(date_short($listing['published_at'])) ?>
                    &middot; Updated <?= e(time_ago($listing['updated_at'])) ?>
                    &middot; <?= (int) $listing['views'] ?> views
                </p>
            </div>

            <div class="detail-section">
                <h2>Technical specifications</h2>
                <?php if ($specRows): ?>
                    <dl class="spec-table">
                        <?php foreach ($specRows as $label => $value): ?>
                            <div><dt><?= e($label) ?></dt><dd><?= e((string) $value) ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                <?php else: ?>
                    <p class="muted">The seller has not added technical details yet.</p>
                <?php endif; ?>
            </div>

            <?php if (!empty($listing['description'])): ?>
                <div class="detail-section">
                    <h2>Vehicle description</h2>
                    <div class="prose"><?= nl2br(e((string) $listing['description'])) ?></div>
                    <?php if (!empty($listing['notes'])): ?>
                        <div class="divider"></div>
                        <h3>Additional notes</h3>
                        <div class="prose"><?= nl2br(e((string) $listing['notes'])) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="detail-section" id="contact">
                <h2>Contact the seller</h2>
                <div class="seller-box">
                    <span class="seller-box__logo">
                        <?php if (!empty($listing['seller_logo'])): ?>
                            <img src="<?= e($listing['seller_logo']) ?>" alt="<?= e($sellerName) ?>">
                        <?php else: ?>
                            <?= e(initials($sellerName)) ?>
                        <?php endif; ?>
                    </span>
                    <div class="seller-box__body">
                        <strong><?= e($sellerName) ?></strong>
                        <span><?= e(ucfirst((string) ($listing['seller_type'] ?? 'seller'))) ?> &middot; <?= e($listing['country_name'] ?? '—') ?></span>
                        <?php if (($listing['verification_status'] ?? '') === 'approved'): ?>
                            <span class="badge badge--green" style="align-self:flex-start;"><?= icon('shield') ?> Verified seller</span>
                        <?php endif; ?>
                        <a class="section__link" href="<?= e(seller_url($listing)) ?>">View seller profile <?= icon('arrow') ?></a>
                    </div>
                </div>

                <div class="divider"></div>

                <?php if (!current_user()): ?>
                    <p class="notice notice--info"><?= icon('lock') ?> Log in or create a free account to see the seller's contact details, send an inquiry and message the seller.</p>
                    <div class="form-actions" style="border:0; padding:0; margin-top:12px;">
                        <a class="btn btn-navy" href="/login">Log in</a>
                        <a class="btn btn-outline" href="/register">Create an account</a>
                    </div>
                <?php elseif ($isOwner): ?>
                    <p class="notice"><?= icon('eye') ?> This is your own listing. Manage it from your seller dashboard.</p>
                    <a class="btn btn-outline btn-sm" href="/dashboard/listings/<?= (int) $listing['id'] ?>/edit">Edit listing</a>
                <?php else: ?>
                    <dl class="spec-table" style="margin-bottom:18px;">
                        <?php if (!empty($listing['contact_name'])): ?><div><dt>Contact person</dt><dd><?= e($listing['contact_name']) ?></dd></div><?php endif; ?>
                        <?php if (!empty($listing['contact_phone'])): ?><div><dt>Phone</dt><dd><?= e($listing['contact_phone']) ?></dd></div><?php endif; ?>
                        <?php if (!empty($listing['contact_email'])): ?><div><dt>Email</dt><dd><?= e($listing['contact_email']) ?></dd></div><?php endif; ?>
                    </dl>

                    <form method="post" action="/inquiries" class="panel" style="background:var(--bg);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                        <h3 style="margin-bottom:12px;">Send an inquiry</h3>
                        <div class="form-grid">
                            <label class="field">
                                <span class="field__label">Your name</span>
                                <input type="text" name="name" value="<?= e((string) old('name', current_user()['full_name'])) ?>" required>
                                <?php if (error_for('name')): ?><span class="form-error"><?= e(error_for('name')) ?></span><?php endif; ?>
                            </label>
                            <label class="field">
                                <span class="field__label">Email</span>
                                <input type="email" name="email" value="<?= e((string) old('email', current_user()['email'])) ?>" required>
                                <?php if (error_for('email')): ?><span class="form-error"><?= e(error_for('email')) ?></span><?php endif; ?>
                            </label>
                            <label class="field">
                                <span class="field__label">Phone (optional)</span>
                                <input type="tel" name="phone" value="<?= e((string) old('phone', current_user()['phone'])) ?>">
                            </label>
                            <label class="field field--full">
                                <span class="field__label">Message</span>
                                <textarea name="message" rows="4" required placeholder="Ask about availability, service history, transport or export documents."><?= e((string) old('message')) ?></textarea>
                                <?php if (error_for('message')): ?><span class="form-error"><?= e(error_for('message')) ?></span><?php endif; ?>
                            </label>
                        </div>
                        <button class="btn btn-primary" type="submit"><?= icon('mail') ?> Send inquiry</button>
                    </form>

                    <form method="post" action="/messages/start" class="panel" style="margin-top:14px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                        <h3 style="margin-bottom:10px;">Message the seller</h3>
                        <label class="field">
                            <span class="field__label">Start a conversation</span>
                            <textarea name="message" rows="3" placeholder="Hello, is this vehicle still available?"></textarea>
                        </label>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <button class="btn btn-navy" type="submit"><?= icon('message') ?> Send message</button>
                            <?php if ($conversationId): ?>
                                <a class="btn btn-outline" href="/messages/<?= (int) $conversationId ?>">Open conversation</a>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <aside class="detail__aside">
            <div class="summary-card">
                <div class="summary-card__badges">
                    <?php if ($listing['is_featured']): ?><span class="badge badge--accent">Featured</span><?php endif; ?>
                    <span class="badge <?= e(status_badge((string) $listing['status'])) ?>"><?= e(status_label((string) $listing['status'])) ?></span>
                    <?php if (!empty($listing['is_sample'])): ?><span class="badge badge--grey">Development sample</span><?php endif; ?>
                </div>

                <div>
                    <div class="summary-card__price"><?= e($price) ?></div>
                    <small class="muted"><?= $listing['price_negotiable'] ? 'Negotiable price &middot; ' : 'Fixed price &middot; ' ?><?= e((string) $listing['currency']) ?> as set by the seller</small>
                </div>

                <div class="summary-card__meta">
                    <span><?= icon('calendar') ?> <?= (int) $listing['production_year'] ?> &middot; <?= e(condition_types()[$listing['vehicle_condition']] ?? 'Used') ?></span>
                    <?php if ($listing['mileage'] !== null): ?><span><?= icon('gauge') ?> <?= num($listing['mileage']) ?> km</span><?php endif; ?>
                    <?php if ($listing['power_hp'] !== null): ?><span><?= icon('chart') ?> <?= num($listing['power_hp']) ?> HP<?= $listing['power_kw'] !== null ? ' / ' . num($listing['power_kw']) . ' kW' : '' ?></span><?php endif; ?>
                    <?php if ($listing['gearbox']): ?><span><?= icon('settings') ?> <?= e(gearbox_types()[$listing['gearbox']] ?? ucfirst((string) $listing['gearbox'])) ?><?= $listing['axle_configuration'] ? ' &middot; ' . e((string) $listing['axle_configuration']) : '' ?></span><?php endif; ?>
                    <span><?= icon('pin') ?> <?= e(($listing['city'] ? $listing['city'] . ', ' : '') . ($listing['country_name'] ?? '—')) ?></span>
                    <span><?= icon('user') ?> <?= e($sellerName) ?></span>
                </div>

                <div class="summary-card__actions">
                    <a class="btn btn-primary btn-block" href="#contact"><?= icon('mail') ?> Contact seller</a>
                    <div class="summary-card__row">
                        <form method="post" action="/favorites/toggle">
                            <?= csrf_field() ?>
                            <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                            <button class="btn btn-outline" type="submit"><?= icon('heart') ?> <?= $isFavorite ? 'Saved' : 'Save' ?></button>
                        </form>
                        <form method="post" action="/compare/add">
                            <?= csrf_field() ?>
                            <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                            <button class="btn btn-outline" type="submit"><?= icon('compare') ?> <?= $inCompare ? 'In comparison' : 'Compare' ?></button>
                        </form>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="/compare">Open comparison list</a>
                </div>

                <details>
                    <summary class="muted small" style="cursor:pointer;">Report this listing</summary>
                    <form method="post" action="/reports" style="margin-top:10px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="listing_id" value="<?= (int) $listing['id'] ?>">
                        <label class="field">
                            <span class="field__label">Reason</span>
                            <select name="reason" required>
                                <option value="">Choose a reason</option>
                                <option value="Incorrect information">Incorrect information</option>
                                <option value="Suspected fraud">Suspected fraud</option>
                                <option value="Duplicate listing">Duplicate listing</option>
                                <option value="Sold vehicle">Vehicle already sold</option>
                                <option value="Other">Other</option>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Details (optional)</span>
                            <textarea name="details" rows="2"></textarea>
                        </label>
                        <button class="btn btn-danger btn-sm" type="submit">Submit report</button>
                    </form>
                </details>

                <p class="small muted" style="margin:0;">KUHANN is a marketplace only. Verify the vehicle and documents with the seller before any payment.</p>
            </div>
        </aside>
    </div>
</div>

<?php if (!empty($similar)): ?>
    <section class="section section--muted">
        <div class="container">
            <div class="section__head">
                <div>
                    <p class="eyebrow">Similar vehicles</p>
                    <h2>You may also consider</h2>
                </div>
                <a class="section__link" href="/category/<?= e($listing['category_slug']) ?>">All <?= e($listing['category_name']) ?> <?= icon('arrow') ?></a>
            </div>
            <div class="listing-grid listing-grid--4">
                <?php foreach ($similar as $item): ?>
                    <?php partial('listing-card', ['listing' => $item]); ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Vehicle',
    'name' => $listing['title'],
    'brand' => ['@type' => 'Brand', 'name' => $listing['brand_name']],
    'model' => $listing['model_name'],
    'vehicleModelDate' => (string) $listing['production_year'],
    'mileageFromOdometer' => $listing['mileage'] !== null ? ['@type' => 'QuantitativeValue', 'value' => (int) $listing['mileage'], 'unitCode' => 'KMT'] : null,
    'vehicleEngine' => $listing['power_hp'] !== null ? ['@type' => 'EngineSpecification', 'enginePower' => ['@type' => 'QuantitativeValue', 'value' => (int) $listing['power_hp'], 'unitText' => 'HP']] : null,
    'offers' => [
        '@type' => 'Offer',
        'price' => $listing['price'] !== null ? (float) $listing['price'] : null,
        'priceCurrency' => $listing['currency'],
        'availability' => $listing['status'] === 'sold' ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
        'url' => absolute_url(listing_url($listing)),
    ],
    'image' => $primary ? absolute_url($primary) : null,
    'description' => mb_substr(strip_tags((string) $listing['description']), 0, 500),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
</script>

<div class="lightbox" id="lightbox" role="dialog" aria-label="Photo viewer">
    <button type="button" class="lightbox__close" aria-label="Close">&times;</button>
    <img src="" alt="">
</div>
