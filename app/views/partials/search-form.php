<?php
$searchCategories = nav_categories();
$searchBrands = brands_list();
$searchCountries = countries_list();
$searchFilters = $filters ?? [];
?>
<form class="search-panel" action="/search" method="get" role="search" aria-label="Vehicle search">
    <div class="search-panel__grid">
        <label class="field">
            <span class="field__label">Category</span>
            <select name="category">
                <option value="">All categories</option>
                <?php foreach ($searchCategories as $groupKey => $group): ?>
                    <?php if (!$group) { continue; } ?>
                    <optgroup label="<?= e(ucfirst($groupKey === 'commercial' ? 'Commercial vehicles' : $groupKey)) ?>">
                        <?php foreach ($group as $category): ?>
                            <option value="<?= e($category['slug']) ?>" <?= ($searchFilters['category'] ?? '') === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span class="field__label">Brand</span>
            <select name="brand" data-brand-select>
                <option value="">Any brand</option>
                <?php foreach ($searchBrands as $brand): ?>
                    <option value="<?= (int) $brand['id'] ?>" <?= (string) ($searchFilters['brand'] ?? '') === (string) $brand['id'] ? 'selected' : '' ?>><?= e($brand['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label class="field">
            <span class="field__label">Model</span>
            <select name="model" data-model-select data-selected="<?= e((string) ($searchFilters['model'] ?? '')) ?>">
                <option value="">Any model</option>
            </select>
        </label>

        <label class="field">
            <span class="field__label">Year from</span>
            <input type="number" name="year_from" min="1950" max="<?= (int) date('Y') + 1 ?>" placeholder="e.g. 2018" value="<?= e((string) ($searchFilters['year_from'] ?? '')) ?>">
        </label>

        <label class="field">
            <span class="field__label">Max price</span>
            <input type="number" name="price_max" min="0" step="500" placeholder="e.g. 60000" value="<?= e((string) ($searchFilters['price_max'] ?? '')) ?>">
        </label>

        <label class="field">
            <span class="field__label">Country</span>
            <select name="country">
                <option value="">Any country</option>
                <?php foreach ($searchCountries as $country): ?>
                    <option value="<?= e($country['code']) ?>" <?= ($searchFilters['country'] ?? '') === $country['code'] ? 'selected' : '' ?>><?= e($country['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <div class="search-panel__actions">
        <a class="search-panel__advanced" href="/search">Advanced search <?= icon('arrow') ?></a>
        <button class="btn btn-primary btn-lg" type="submit"><?= icon('search') ?> Search vehicles</button>
    </div>
</form>
