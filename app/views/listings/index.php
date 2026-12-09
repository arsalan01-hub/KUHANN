<?php
$items = $result['items'];
$filterLabels = [
    'q' => 'Keyword', 'category' => 'Category', 'brand' => 'Brand', 'model' => 'Model',
    'year_from' => 'Year from', 'year_to' => 'Year to', 'country' => 'Country', 'city' => 'City',
    'condition' => 'Condition', 'seller_type' => 'Seller type', 'price_min' => 'Min price',
    'price_max' => 'Max price', 'currency' => 'Currency', 'mileage_min' => 'Mileage from',
    'mileage_max' => 'Mileage to', 'power_hp_min' => 'Power from (HP)', 'power_kw_min' => 'Power from (kW)',
    'capacity_min' => 'Capacity from', 'fuel' => 'Fuel', 'gearbox' => 'Gearbox', 'gears_min' => 'Gears from',
    'euro' => 'Emission class', 'axles_min' => 'Axles from', 'axle_configuration' => 'Axle configuration',
    'cab' => 'Cab type', 'body' => 'Body type', 'featured' => 'Featured only',
];
$sortOptions = [
    'newest' => 'Newest first',
    'oldest' => 'Oldest first',
    'price_asc' => 'Lowest price',
    'price_desc' => 'Highest price',
    'mileage_asc' => 'Lowest mileage',
    'mileage_desc' => 'Highest mileage',
    'year_desc' => 'Newest production year',
    'year_asc' => 'Oldest production year',
];
$activeFilters = array_filter($filters, static fn ($key) => $key !== 'sort' && $key !== 'nav_group', ARRAY_FILTER_USE_KEY);
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="/">Home</a><span>/</span><span><?= e($heading) ?></span>
    </nav>

    <div class="page-head">
        <h1><?= e($heading) ?></h1>
        <?php if (!empty($headingDescription)): ?><p><?= e($headingDescription) ?></p><?php endif; ?>
    </div>

    <div class="results">
        <button class="filters-toggle" type="button" data-filters-toggle aria-controls="results-filters" aria-expanded="false">
            <?= icon('tune') ?> Show search filters
        </button>

        <aside class="results__sidebar" id="results-filters">
            <?php partial('filters', ['filters' => $filters]); ?>
        </aside>

        <div class="results__main">
            <div class="results__toolbar">
                <p class="results__count"><strong><?= (int) $result['total'] ?></strong> <?= (int) $result['total'] === 1 ? 'vehicle' : 'vehicles' ?> found</p>

                <form class="sort-form" method="get" action="<?= e(request_path()) ?>">
                    <?php foreach ($filters as $key => $value): ?>
                        <?php if ($key === 'sort') { continue; } ?>
                        <input type="hidden" name="<?= e((string) $key) ?>" value="<?= e((string) $value) ?>">
                    <?php endforeach; ?>
                    <label for="sort">Sort by</label>
                    <select name="sort" id="sort" data-auto-submit>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= ($filters['sort'] ?? 'newest') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <?php if ($activeFilters): ?>
                <div class="active-filters">
                    <?php foreach ($activeFilters as $key => $value): ?>
                        <a href="<?= e('/search' . query_with([$key => null, 'page' => null])) ?>">
                            <?= e($filterLabels[$key] ?? ucfirst((string) $key)) ?>: <?= e((string) $value) ?> &times;
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (current_user()): ?>
                <form class="panel" method="post" action="/saved-searches" style="padding:14px; margin-bottom:16px; display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="params" value="<?= e(http_build_query($filters)) ?>">
                    <label class="field" style="margin:0; flex:1; min-width:200px;">
                        <span class="field__label">Save this search</span>
                        <input type="text" name="name" placeholder="e.g. Volvo FH 6x2 under 50 000 EUR" maxlength="120">
                    </label>
                    <button class="btn btn-outline btn-sm" type="submit"><?= icon('plus') ?> Save search</button>
                </form>
            <?php endif; ?>

            <?php if ($items): ?>
                <div class="listing-grid listing-grid--3">
                    <?php foreach ($items as $listing): ?>
                        <?php partial('listing-card', ['listing' => $listing]); ?>
                    <?php endforeach; ?>
                </div>

                <?php partial('pagination', ['page' => $result['page'], 'pages' => $result['pages']]); ?>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No vehicles match these filters</h2>
                    <p>Try removing a filter, widening the year range or searching a different country.</p>
                    <a class="btn btn-navy" href="/search">Clear all filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
