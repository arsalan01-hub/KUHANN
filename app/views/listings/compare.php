<?php
$rows = [
    'Brand' => static fn (array $l) => $l['brand_name'],
    'Model' => static fn (array $l) => $l['model_name'] ?? '—',
    'Production year' => static fn (array $l) => (string) $l['production_year'],
    'Price' => static fn (array $l) => $l['price'] !== null ? money((float) $l['price'], (string) $l['currency']) : 'On request',
    'Mileage' => static fn (array $l) => $l['mileage'] !== null ? num($l['mileage']) . ' km' : '—',
    'Engine power' => static fn (array $l) => $l['power_hp'] !== null ? num($l['power_hp']) . ' HP' : '—',
    'Engine capacity' => static fn (array $l) => $l['engine_capacity'] !== null ? num($l['engine_capacity']) . ' cm³' : '—',
    'Gearbox' => static fn (array $l) => $l['gearbox'] ? (gearbox_types()[$l['gearbox']] ?? $l['gearbox']) : '—',
    'Emission class' => static fn (array $l) => $l['euro_class'] ?: '—',
    'Axle configuration' => static fn (array $l) => $l['axle_configuration'] ?: '—',
    'Fuel' => static fn (array $l) => $l['fuel_type'] ? (fuel_types()[$l['fuel_type']] ?? $l['fuel_type']) : '—',
    'Cab type' => static fn (array $l) => $l['cab_type'] ?: '—',
    'Body type' => static fn (array $l) => $l['body_type'] ?: '—',
    'Country' => static fn (array $l) => $l['country_name'] ?? '—',
    'Condition' => static fn (array $l) => condition_types()[$l['vehicle_condition']] ?? '—',
];
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Compare vehicles</span></nav>
    <div class="page-head">
        <h1>Compare vehicles</h1>
        <p>Up to four vehicles side by side. Differences between the selected vehicles are highlighted.</p>
    </div>

    <?php if (!$items): ?>
        <div class="empty-state" style="margin-bottom:48px;">
            <h2>Nothing to compare yet</h2>
            <p>Add vehicles with the compare button on any listing card or vehicle page.</p>
            <a class="btn btn-navy" href="/search">Browse vehicles</a>
        </div>
    <?php else: ?>
        <div class="compare-wrap">
            <table class="compare-table">
                <thead>
                    <tr>
                        <th scope="col">Specification</th>
                        <?php foreach ($items as $item): ?>
                            <th scope="col">
                                <div class="compare-vehicle">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?= e($item['image']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                                    <?php endif; ?>
                                    <a href="<?= e(listing_url($item)) ?>"><?= e($item['title']) ?></a>
                                    <span class="muted small"><?= e($item['country_name'] ?? '—') ?></span>
                                    <form method="post" action="/compare/remove">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>">
                                        <button class="btn btn-ghost btn-sm" type="submit">Remove</button>
                                    </form>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $label => $resolver): ?>
                        <?php
                        $values = array_map($resolver, $items);
                        $distinct = array_unique(array_map('strval', $values));
                        $different = count($distinct) > 1;
                        ?>
                        <tr>
                            <th scope="row"><?= e($label) ?></th>
                            <?php foreach ($values as $value): ?>
                                <td class="<?= $different ? 'is-different' : '' ?>"><?= e((string) $value) ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </table>
        </div>

        <form method="post" action="/compare/clear" style="margin-bottom:48px;">
            <?= csrf_field() ?>
            <button class="btn btn-outline" type="submit"><?= icon('trash') ?> Clear comparison</button>
        </form>
    <?php endif; ?>
</div>
