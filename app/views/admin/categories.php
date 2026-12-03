<div class="admin-head">
    <div>
        <h1>Vehicle categories</h1>
        <p>Categories appear in the navigation, search filters and listing form. Deactivate instead of deleting when vehicles are attached.</p>
    </div>
</div>

<section class="panel" style="margin-bottom:16px;">
    <div class="panel__head"><h2>Add category</h2></div>
    <form method="post" action="/admin/categories" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="form-grid form-grid--3">
            <label class="field">
                <span class="field__label">Name</span>
                <input type="text" name="name" placeholder="e.g. Tanker Trucks" required>
            </label>
            <label class="field">
                <span class="field__label">Navigation group</span>
                <select name="nav_group">
                    <option value="trucks">Trucks</option>
                    <option value="trailers">Trailers</option>
                    <option value="commercial">Commercial vehicles</option>
                </select>
            </label>
            <label class="field">
                <span class="field__label">Order</span>
                <input type="number" name="sort_order" value="0">
            </label>
            <label class="field">
                <span class="field__label">Description</span>
                <input type="text" name="description" maxlength="255">
            </label>
            <label class="field">
                <span class="field__label">Image</span>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </label>
            <label class="field" style="flex-direction:row; align-items:center; gap:8px;">
                <input type="checkbox" name="is_active" value="1" checked> <span class="field__label" style="margin:0;">Active</span>
            </label>
        </div>
        <button class="btn btn-primary" type="submit"><?= icon('plus') ?> Add category</button>
    </form>
</section>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Category</th><th>Group</th><th>Slug</th><th>Vehicles</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($items as $category): ?>
                    <tr>
                        <td>
                            <form method="post" action="/admin/categories" id="cat-<?= (int) $category['id'] ?>" enctype="multipart/form-data" style="display:flex; gap:6px; align-items:center;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <input type="text" name="name" value="<?= e($category['name']) ?>" style="padding:6px 8px; font-size:.82rem;">
                            </form>
                        </td>
                        <td>
                            <select form="cat-<?= (int) $category['id'] ?>" name="nav_group" style="padding:6px 8px; font-size:.8rem;">
                                <?php foreach (['trucks' => 'Trucks', 'trailers' => 'Trailers', 'commercial' => 'Commercial'] as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $category['nav_group'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="muted small"><?= e($category['slug']) ?></td>
                        <td><?= (int) $category['vehicle_count'] ?></td>
                        <td><span class="badge <?= (int) $category['is_active'] === 1 ? 'badge--green' : 'badge--grey' ?>"><?= (int) $category['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <div class="table__actions">
                                <input form="cat-<?= (int) $category['id'] ?>" type="number" name="sort_order" value="<?= (int) $category['sort_order'] ?>" style="width:64px; padding:6px 8px; font-size:.8rem;" title="Order">
                                <label style="display:flex; align-items:center; gap:4px; font-size:.75rem;">
                                    <input form="cat-<?= (int) $category['id'] ?>" type="checkbox" name="is_active" value="1" <?= (int) $category['is_active'] === 1 ? 'checked' : '' ?>> Active
                                </label>
                                <input form="cat-<?= (int) $category['id'] ?>" type="file" name="image" accept="image/jpeg,image/png,image/webp" style="width:150px; font-size:.72rem;">
                                <button form="cat-<?= (int) $category['id'] ?>" class="btn btn-outline btn-sm" type="submit">Save</button>
                                <form method="post" action="/admin/categories/<?= (int) $category['id'] ?>/delete" data-confirm="Delete this category? If vehicles use it, it will be deactivated instead.">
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
</div>
