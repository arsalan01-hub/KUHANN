<?php
$isEdit = $listing !== null;
$action = $isEdit ? '/dashboard/listings/' . (int) $listing['id'] : '/dashboard/listings';
$val = static function (string $key, $default = '') use ($listing) {
    $old = old($key, null);
    if ($old !== null && $old !== '') {
        return $old;
    }
    if ($listing !== null && array_key_exists($key, $listing)) {
        return $listing[$key];
    }
    return $default;
};
$groupedCategories = ['trucks' => [], 'trailers' => [], 'commercial' => []];
foreach ($categories as $category) {
    $groupedCategories[$category['nav_group']][] = $category;
}
$groupNames = ['trucks' => 'Trucks', 'trailers' => 'Trailers', 'commercial' => 'Commercial vehicles'];
$steps = ['Basic information', 'Technical', 'Price', 'Location', 'Images', 'Description', 'Contact'];
?>
<div class="container">
    <div class="dash">
        <?php partial('seller-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1><?= $isEdit ? 'Edit listing' : 'Create a listing' ?></h1>
                    <p><?= $isEdit ? 'Update the vehicle details and manage the photos.' : 'Describe the vehicle accurately. You can save a draft at any time.' ?></p>
                </div>
                <?php if ($isEdit): ?>
                    <span class="badge <?= e(status_badge((string) $listing['status'])) ?>"><?= e(status_label((string) $listing['status'])) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($isEdit && $listing['status'] === 'rejected' && !empty($listing['rejection_reason'])): ?>
                <p class="notice"><?= icon('flag') ?> <span><strong>Rejected by moderation:</strong> <?= e((string) $listing['rejection_reason']) ?></span></p>
            <?php endif; ?>

            <div class="steps">
                <?php foreach ($steps as $index => $step): ?>
                    <span><?= $index + 1 ?>. <?= e($step) ?></span>
                <?php endforeach; ?>
            </div>

            <form method="post" action="<?= e($action) ?>" novalidate>
                <?= csrf_field() ?>

                <section class="panel form-section">
                    <legend>Step 1 — Basic information</legend>
                    <div class="form-grid">
                        <label class="field field--full">
                            <span class="field__label">Listing title *</span>
                            <input type="text" name="title" value="<?= e((string) $val('title')) ?>" maxlength="190" placeholder="e.g. 2019 Volvo FH 500 6x2 Globetrotter" required>
                            <?php if (error_for('title')): ?><span class="form-error"><?= e(error_for('title')) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Vehicle category *</span>
                            <select name="category_id" required>
                                <option value="">Select category</option>
                                <?php foreach ($groupedCategories as $groupKey => $group): ?>
                                    <?php if (!$group) { continue; } ?>
                                    <optgroup label="<?= e($groupNames[$groupKey]) ?>">
                                        <?php foreach ($group as $category): ?>
                                            <option value="<?= (int) $category['id'] ?>" <?= (string) $val('category_id') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <?php if (error_for('category_id')): ?><span class="form-error"><?= e(error_for('category_id')) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Condition *</span>
                            <select name="vehicle_condition">
                                <?php foreach (condition_types() as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $val('vehicle_condition', 'used') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Brand *</span>
                            <select name="brand_id" data-brand-select required>
                                <option value="">Select brand</option>
                                <?php foreach ($brands as $brand): ?>
                                    <option value="<?= (int) $brand['id'] ?>" <?= (string) $val('brand_id') === (string) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (error_for('brand_id')): ?><span class="form-error"><?= e(error_for('brand_id')) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Model</span>
                            <select name="model_id" data-model-select data-selected="<?= e((string) $val('model_id')) ?>">
                                <option value="">Select model</option>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Production year *</span>
                            <input type="number" name="production_year" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) $val('production_year', date('Y'))) ?>" required>
                            <?php if (error_for('production_year')): ?><span class="form-error"><?= e(error_for('production_year')) ?></span><?php endif; ?>
                        </label>
                    </div>
                </section>

                <section class="panel form-section">
                    <legend>Step 2 — Technical information</legend>
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Mileage (km)</span>
                            <input type="number" name="mileage" min="0" step="1" value="<?= e((string) $val('mileage')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Engine power (HP)</span>
                            <input type="number" name="power_hp" min="0" value="<?= e((string) $val('power_hp')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Engine power (kW)</span>
                            <input type="number" name="power_kw" min="0" value="<?= e((string) $val('power_kw')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Engine capacity (cm³)</span>
                            <input type="number" name="engine_capacity" min="0" step="1" value="<?= e((string) $val('engine_capacity')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Fuel type</span>
                            <select name="fuel_type">
                                <option value="">Select fuel</option>
                                <?php foreach (fuel_types() as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $val('fuel_type') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Gearbox</span>
                            <select name="gearbox">
                                <option value="">Select gearbox</option>
                                <?php foreach (gearbox_types() as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $val('gearbox') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Number of gears</span>
                            <input type="number" name="gears" min="0" max="20" value="<?= e((string) $val('gears')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Emission class</span>
                            <select name="euro_class">
                                <option value="">Select class</option>
                                <?php foreach (euro_classes() as $euro): ?>
                                    <option value="<?= e($euro) ?>" <?= $val('euro_class') === $euro ? 'selected' : '' ?>><?= e($euro) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Number of axles</span>
                            <input type="number" name="axles" min="0" max="10" value="<?= e((string) $val('axles')) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Axle configuration</span>
                            <select name="axle_configuration">
                                <option value="">Select configuration</option>
                                <?php foreach (axle_configurations() as $axle): ?>
                                    <option value="<?= e($axle) ?>" <?= $val('axle_configuration') === $axle ? 'selected' : '' ?>><?= e($axle) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Cab type</span>
                            <select name="cab_type">
                                <option value="">Select cab</option>
                                <?php foreach (cab_types() as $cab): ?>
                                    <option value="<?= e($cab) ?>" <?= $val('cab_type') === $cab ? 'selected' : '' ?>><?= e($cab) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Body type</span>
                            <input type="text" name="body_type" value="<?= e((string) $val('body_type')) ?>" placeholder="e.g. Curtain sider">
                        </label>
                    </div>
                </section>

                <section class="panel form-section">
                    <legend>Step 3 — Price</legend>
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Price *</span>
                            <input type="number" name="price" min="0" step="0.01" value="<?= e((string) $val('price')) ?>" required>
                            <?php if (error_for('price')): ?><span class="form-error"><?= e(error_for('price')) ?></span><?php endif; ?>
                        </label>
                        <label class="field">
                            <span class="field__label">Currency *</span>
                            <select name="currency">
                                <?php foreach (currency_options() as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $val('currency', 'EUR') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field" style="justify-content:flex-end;">
                            <span class="field__label">Price type</span>
                            <label style="display:flex; align-items:center; gap:8px; font-size:.9rem;">
                                <input type="checkbox" name="price_negotiable" value="1" <?= (int) $val('price_negotiable', 1) === 1 ? 'checked' : '' ?>>
                                Negotiable
                            </label>
                        </label>
                    </div>
                    <p class="field__hint">Prices are published in the currency you choose. KUHANN does not apply currency conversion.</p>
                </section>

                <section class="panel form-section">
                    <legend>Step 4 — Location</legend>
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Country *</span>
                            <select name="country_id">
                                <option value="">Select country</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?= (int) $country['id'] ?>" <?= (string) $val('country_id', (string) $currentUser['country_id']) === (string) $country['id'] ? 'selected' : '' ?>><?= e($country['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">City *</span>
                            <input type="text" name="city" value="<?= e((string) $val('city', (string) $currentUser['city'])) ?>">
                        </label>
                    </div>
                </section>

                <section class="panel form-section">
                    <legend>Step 6 — Description</legend>
                    <label class="field">
                        <span class="field__label">Vehicle description</span>
                        <textarea name="description" rows="7" placeholder="Service history, tyres, recent repairs, equipment, export documents…"><?= e((string) $val('description')) ?></textarea>
                        <span class="field__hint">At least 30 characters are required before submitting for review.</span>
                        <?php if (error_for('description')): ?><span class="form-error"><?= e(error_for('description')) ?></span><?php endif; ?>
                    </label>
                    <label class="field">
                        <span class="field__label">Additional notes</span>
                        <textarea name="notes" rows="3" placeholder="Optional: delivery terms, viewing arrangements, VAT status."><?= e((string) $val('notes')) ?></textarea>
                    </label>
                </section>

                <section class="panel form-section">
                    <legend>Step 7 — Contact details</legend>
                    <div class="form-grid form-grid--3">
                        <label class="field">
                            <span class="field__label">Contact name *</span>
                            <input type="text" name="contact_name" value="<?= e((string) $val('contact_name', (string) $currentUser['full_name'])) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Phone *</span>
                            <input type="tel" name="contact_phone" value="<?= e((string) $val('contact_phone', (string) $currentUser['phone'])) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Email *</span>
                            <input type="email" name="contact_email" value="<?= e((string) $val('contact_email', (string) $currentUser['email'])) ?>">
                            <?php if (error_for('contact_email')): ?><span class="form-error"><?= e(error_for('contact_email')) ?></span><?php endif; ?>
                        </label>
                    </div>
                </section>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Save draft' ?></button>
                    <a class="btn btn-ghost" href="/dashboard/listings">Cancel</a>
                    <span class="field__hint" style="margin-left:auto;">Drafts are private until you submit them for review.</span>
                </div>
            </form>

            <?php if ($isEdit): ?>
                <section class="panel form-section">
                    <legend>Step 5 — Photos</legend>
                    <p class="muted small">Add up to 15 photos. The first photo becomes the primary image; you can change the order at any time. JPG, PNG or WebP up to 6 MB each.</p>

                    <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/images" enctype="multipart/form-data" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">
                        <?= csrf_field() ?>
                        <label class="field" style="flex:1; min-width:240px; margin:0;">
                            <span class="field__label">Upload photos</span>
                            <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" data-image-input="#upload-preview">
                        </label>
                        <button class="btn btn-navy" type="submit"><?= icon('image') ?> Upload</button>
                    </form>
                    <div class="image-manager" id="upload-preview" style="margin-top:14px;"></div>

                    <?php if ($images): ?>
                        <div class="image-manager" style="margin-top:18px;">
                            <?php foreach ($images as $image): ?>
                                <div class="image-manager__item">
                                    <img src="<?= e($image['file_path']) ?>" alt="<?= e((string) ($image['alt'] ?? '')) ?>">
                                    <div class="image-manager__body">
                                        <?php if ((int) $image['is_primary'] === 1): ?>
                                            <span class="badge badge--accent">Primary photo</span>
                                        <?php endif; ?>
                                        <div class="image-manager__row">
                                            <?php if ((int) $image['is_primary'] !== 1): ?>
                                                <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/images/<?= (int) $image['id'] ?>/primary">
                                                    <?= csrf_field() ?>
                                                    <button class="btn btn-outline btn-sm" type="submit">Set primary</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/images/<?= (int) $image['id'] ?>/move">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="direction" value="up">
                                                <button class="btn btn-ghost btn-sm" type="submit" aria-label="Move photo up">↑</button>
                                            </form>
                                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/images/<?= (int) $image['id'] ?>/move">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="direction" value="down">
                                                <button class="btn btn-ghost btn-sm" type="submit" aria-label="Move photo down">↓</button>
                                            </form>
                                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/images/<?= (int) $image['id'] ?>/delete" data-confirm="Remove this photo?">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="panel form-section">
                    <legend>Publishing</legend>
                    <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <?php if (in_array($listing['status'], ['draft', 'rejected'], true)): ?>
                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/submit">
                                <?= csrf_field() ?>
                                <button class="btn btn-primary" type="submit"><?= icon('check') ?> Submit for review</button>
                            </form>
                        <?php endif; ?>

                        <?php if (in_array($listing['status'], ['published', 'reserved'], true)): ?>
                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/status">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="reserved">
                                <button class="btn btn-outline" type="submit">Mark reserved</button>
                            </form>
                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/status">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="sold">
                                <button class="btn btn-outline" type="submit">Mark sold</button>
                            </form>
                            <form method="post" action="/dashboard/listings/<?= (int) $listing['id'] ?>/status" data-confirm="Withdraw this listing from the marketplace?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="removed">
                                <button class="btn btn-danger" type="submit">Withdraw listing</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($listing['status'] === 'published'): ?>
                            <a class="btn btn-ghost" href="/vehicle/<?= (int) $listing['id'] ?>-<?= e($listing['slug']) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> View public page</a>
                        <?php endif; ?>
                    </div>
                    <?php if (in_array($listing['status'], ['pending'], true)): ?>
                        <p class="notice" style="margin-top:14px;"><?= icon('clock') ?> This listing is waiting for KUHANN moderation. You will receive a notification when it is approved.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
