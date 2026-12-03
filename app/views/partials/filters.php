<?php
$f = $filters ?? [];
$categories = nav_categories();
$brands = brands_list();
$countries = countries_list();
?>
<form class="filters" method="get" action="/search" id="filters">
    <div class="filters__head">
        <h2><?= icon('tune') ?> Filters</h2>
        <a href="/search" class="filters__clear">Clear all</a>
    </div>

    <label class="field">
        <span class="field__label">Keyword</span>
        <input type="search" name="q" value="<?= e((string) ($f['q'] ?? '')) ?>" placeholder="Brand, model or keyword">
    </label>

    <details class="filters__group" open>
        <summary>General</summary>
        <label class="field">
            <span class="field__label">Category</span>
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $groupKey => $group): ?>
                    <?php if (!$group) { continue; } ?>
                    <optgroup label="<?= e(ucfirst($groupKey === 'commercial' ? 'Commercial vehicles' : $groupKey)) ?>">
                        <?php foreach ($group as $category): ?>
                            <option value="<?= e($category['slug']) ?>" <?= ($f['category'] ?? '') === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            <span class="field__label">Brand</span>
            <select name="brand" data-brand-select>
                <option value="">Any brand</option>
                <?php foreach ($brands as $brand): ?>
                    <option value="<?= (int) $brand['id'] ?>" <?= (string) ($f['brand'] ?? '') === (string) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">
            <span class="field__label">Model</span>
            <select name="model" data-model-select data-selected="<?= e((string) ($f['model'] ?? '')) ?>">
                <option value="">Any model</option>
            </select>
        </label>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Year from</span>
                <input type="number" name="year_from" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) ($f['year_from'] ?? '')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Year to</span>
                <input type="number" name="year_to" min="1950" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) ($f['year_to'] ?? '')) ?>">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Country</span>
                <select name="country">
                    <option value="">Any</option>
                    <?php foreach ($countries as $country): ?>
                        <option value="<?= e($country['code']) ?>" <?= ($f['country'] ?? '') === $country['code'] ? 'selected' : '' ?>><?= e($country['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field__label">City</span>
                <input type="text" name="city" value="<?= e((string) ($f['city'] ?? '')) ?>" placeholder="e.g. Hamburg">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Condition</span>
                <select name="condition">
                    <option value="">Any</option>
                    <?php foreach (condition_types() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($f['condition'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field__label">Seller type</span>
                <select name="seller_type">
                    <option value="">Any</option>
                    <option value="dealer" <?= ($f['seller_type'] ?? '') === 'dealer' ? 'selected' : '' ?>>Dealer</option>
                    <option value="company" <?= ($f['seller_type'] ?? '') === 'company' ? 'selected' : '' ?>>Company</option>
                    <option value="private" <?= ($f['seller_type'] ?? '') === 'private' ? 'selected' : '' ?>>Private seller</option>
                </select>
            </label>
        </div>
    </details>

    <details class="filters__group" open>
        <summary>Price</summary>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Min price</span>
                <input type="number" name="price_min" min="0" step="500" value="<?= e((string) ($f['price_min'] ?? '')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Max price</span>
                <input type="number" name="price_max" min="0" step="500" value="<?= e((string) ($f['price_max'] ?? '')) ?>">
            </label>
        </div>
        <label class="field">
            <span class="field__label">Currency</span>
            <select name="currency">
                <option value="">Any currency</option>
                <?php foreach (currency_options() as $code => $label): ?>
                    <option value="<?= e($code) ?>" <?= ($f['currency'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <p class="filters__hint">Prices are shown in the seller's currency. KUHANN does not apply currency conversion.</p>
    </details>

    <details class="filters__group">
        <summary>Technical</summary>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Mileage from</span>
                <input type="number" name="mileage_min" min="0" step="1000" value="<?= e((string) ($f['mileage_min'] ?? '')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Mileage to</span>
                <input type="number" name="mileage_max" min="0" step="1000" value="<?= e((string) ($f['mileage_max'] ?? '')) ?>">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Power from (HP)</span>
                <input type="number" name="power_hp_min" min="0" step="10" value="<?= e((string) ($f['power_hp_min'] ?? '')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Power from (kW)</span>
                <input type="number" name="power_kw_min" min="0" step="10" value="<?= e((string) ($f['power_kw_min'] ?? '')) ?>">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Capacity from (cm³)</span>
                <input type="number" name="capacity_min" min="0" step="100" value="<?= e((string) ($f['capacity_min'] ?? '')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Gears from</span>
                <input type="number" name="gears_min" min="0" max="20" value="<?= e((string) ($f['gears_min'] ?? '')) ?>">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Fuel</span>
                <select name="fuel">
                    <option value="">Any</option>
                    <?php foreach (fuel_types() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($f['fuel'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field__label">Gearbox</span>
                <select name="gearbox">
                    <option value="">Any</option>
                    <?php foreach (gearbox_types() as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= ($f['gearbox'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Emission class</span>
                <select name="euro">
                    <option value="">Any</option>
                    <?php foreach (euro_classes() as $euro): ?>
                        <option value="<?= e($euro) ?>" <?= ($f['euro'] ?? '') === $euro ? 'selected' : '' ?>><?= e($euro) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field__label">Axles from</span>
                <input type="number" name="axles_min" min="0" max="10" value="<?= e((string) ($f['axles_min'] ?? '')) ?>">
            </label>
        </div>
        <div class="field-row">
            <label class="field">
                <span class="field__label">Axle configuration</span>
                <select name="axle_configuration">
                    <option value="">Any</option>
                    <?php foreach (axle_configurations() as $axle): ?>
                        <option value="<?= e($axle) ?>" <?= ($f['axle_configuration'] ?? '') === $axle ? 'selected' : '' ?>><?= e($axle) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span class="field__label">Cab type</span>
                <select name="cab">
                    <option value="">Any</option>
                    <?php foreach (cab_types() as $cab): ?>
                        <option value="<?= e($cab) ?>" <?= ($f['cab'] ?? '') === $cab ? 'selected' : '' ?>><?= e($cab) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label class="field">
            <span class="field__label">Body type</span>
            <input type="text" name="body" value="<?= e((string) ($f['body'] ?? '')) ?>" placeholder="e.g. Curtain sider, Tanker">
        </label>
    </details>

    <?php if (!empty($f['nav_group'])): ?>
        <input type="hidden" name="nav_group" value="<?= e((string) $f['nav_group']) ?>">
    <?php endif; ?>
    <?php if (!empty($f['sort'])): ?>
        <input type="hidden" name="sort" value="<?= e((string) $f['sort']) ?>">
    <?php endif; ?>

    <button class="btn btn-primary btn-block" type="submit"><?= icon('search') ?> Apply filters</button>
    <a class="filters__reset" href="/search">Reset all filters</a>
</form>
