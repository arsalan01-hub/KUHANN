<div class="admin-head">
    <div>
        <h1>Brands, models & countries</h1>
        <p>The vehicle catalogue used by every listing form and search filter.</p>
    </div>
</div>

<div class="admin-grid" style="grid-template-columns: minmax(0,1fr) minmax(0,1fr);">
    <section class="panel" id="brands">
        <div class="panel__head"><h2>Brands</h2></div>
        <form method="post" action="/admin/catalog/brand" style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin-bottom:14px;">
            <?= csrf_field() ?>
            <label class="field" style="margin:0; flex:1; min-width:160px;">
                <span class="field__label">New brand</span>
                <input type="text" name="name" placeholder="e.g. Scania" required>
            </label>
            <button class="btn btn-primary btn-sm" type="submit">Add</button>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Brand</th><th>Models</th><th>Order</th><th>Active</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($brands as $brand): ?>
                        <tr>
                            <td>
                                <form method="post" action="/admin/catalog/brand" id="brand-<?= (int) $brand['id'] ?>" style="display:flex; gap:6px; align-items:center;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $brand['id'] ?>">
                                    <input type="text" name="name" value="<?= e($brand['name']) ?>" style="padding:6px 8px; font-size:.82rem;">
                                </form>
                            </td>
                            <td><?= (int) $brand['model_count'] ?></td>
                            <td><input form="brand-<?= (int) $brand['id'] ?>" type="number" name="sort_order" value="<?= (int) $brand['sort_order'] ?>" style="width:64px; padding:6px 8px; font-size:.82rem;"></td>
                            <td><input form="brand-<?= (int) $brand['id'] ?>" type="checkbox" name="is_active" value="1" <?= (int) $brand['is_active'] === 1 ? 'checked' : '' ?>></td>
                            <td>
                                <div class="table__actions">
                                    <button form="brand-<?= (int) $brand['id'] ?>" class="btn btn-outline btn-sm" type="submit">Save</button>
                                    <form method="post" action="/admin/catalog/brand/<?= (int) $brand['id'] ?>/delete" data-confirm="Delete or deactivate this brand?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel" id="models">
        <div class="panel__head"><h2>Models</h2></div>
        <form method="post" action="/admin/catalog/model" style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin-bottom:14px;">
            <?= csrf_field() ?>
            <label class="field" style="margin:0; min-width:150px;">
                <span class="field__label">Brand</span>
                <select name="brand_id" required>
                    <option value="">Select</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?= (int) $brand['id'] ?>"><?= e($brand['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field" style="margin:0; flex:1; min-width:140px;">
                <span class="field__label">New model</span>
                <input type="text" name="name" placeholder="e.g. FH" required>
            </label>
            <button class="btn btn-primary btn-sm" type="submit">Add</button>
        </form>
        <div class="table-wrap" style="max-height:460px; overflow:auto;">
            <table class="table">
                <thead><tr><th>Model</th><th>Brand</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($models as $model): ?>
                        <tr>
                            <td>
                                <form method="post" action="/admin/catalog/model" id="model-<?= (int) $model['id'] ?>" style="display:flex; gap:6px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $model['id'] ?>">
                                    <input type="hidden" name="brand_id" value="<?= (int) $model['brand_id'] ?>">
                                    <input type="text" name="name" value="<?= e($model['name']) ?>" style="padding:6px 8px; font-size:.82rem;">
                                </form>
                            </td>
                            <td class="muted small"><?= e($model['brand_name']) ?></td>
                            <td>
                                <div class="table__actions">
                                    <button form="model-<?= (int) $model['id'] ?>" class="btn btn-outline btn-sm" type="submit">Save</button>
                                    <form method="post" action="/admin/catalog/model/<?= (int) $model['id'] ?>/delete" data-confirm="Delete or deactivate this model?">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel" id="countries" style="margin-top:16px;">
    <div class="panel__head"><h2>Countries</h2></div>
    <form method="post" action="/admin/catalog/country" style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end; margin-bottom:14px;">
        <?= csrf_field() ?>
        <label class="field" style="margin:0; width:90px;">
            <span class="field__label">Code</span>
            <input type="text" name="code" maxlength="2" placeholder="DE" required>
        </label>
        <label class="field" style="margin:0; flex:1; min-width:180px;">
            <span class="field__label">Country name</span>
            <input type="text" name="name" placeholder="Germany" required>
        </label>
        <label class="field" style="margin:0; width:90px;">
            <span class="field__label">Order</span>
            <input type="number" name="sort_order" value="0">
        </label>
        <label class="field" style="margin:0; flex-direction:row; align-items:center; gap:6px;">
            <input type="checkbox" name="is_active" value="1" checked> <span class="field__label" style="margin:0;">Active</span>
        </label>
        <button class="btn btn-primary btn-sm" type="submit">Add country</button>
    </form>

    <div class="table-wrap" style="max-height:420px; overflow:auto;">
        <table class="table">
            <thead><tr><th>Code</th><th>Name</th><th>Order</th><th>Active</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($countries as $country): ?>
                    <tr>
                        <td><input form="country-<?= (int) $country['id'] ?>" type="text" name="code" value="<?= e($country['code']) ?>" maxlength="2" style="width:64px; padding:6px 8px; font-size:.82rem;"></td>
                        <td>
                            <form method="post" action="/admin/catalog/country" id="country-<?= (int) $country['id'] ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $country['id'] ?>">
                                <input type="text" name="name" value="<?= e($country['name']) ?>" style="padding:6px 8px; font-size:.82rem;">
                            </form>
                        </td>
                        <td><input form="country-<?= (int) $country['id'] ?>" type="number" name="sort_order" value="<?= (int) $country['sort_order'] ?>" style="width:64px; padding:6px 8px; font-size:.82rem;"></td>
                        <td><input form="country-<?= (int) $country['id'] ?>" type="checkbox" name="is_active" value="1" <?= (int) $country['is_active'] === 1 ? 'checked' : '' ?>></td>
                        <td><button form="country-<?= (int) $country['id'] ?>" class="btn btn-outline btn-sm" type="submit">Save</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
