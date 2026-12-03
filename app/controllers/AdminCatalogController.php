<?php

declare(strict_types=1);

final class AdminCatalogController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('brands.manage');

        $brands = db()->query(
            "SELECT b.*, (SELECT COUNT(*) FROM models m WHERE m.brand_id = b.id) AS model_count
             FROM brands b ORDER BY b.sort_order, b.name"
        )->fetchAll();

        $models = db()->query(
            "SELECT m.*, b.name AS brand_name FROM models m JOIN brands b ON b.id = m.brand_id
             ORDER BY b.name, m.name LIMIT 500"
        )->fetchAll();

        $countries = db()->query('SELECT * FROM countries ORDER BY sort_order, name')->fetchAll();

        view('admin/catalog', [
            'pageTitle' => 'Brands, models & countries — KUHANN administration',
            'brands' => $brands,
            'models' => $models,
            'countries' => $countries,
        ]);
    }

    public function saveBrand(): void
    {
        Auth::requireAdminArea();
        require_permission('brands.manage');

        $id = (int) input('id', 0);
        $name = trim((string) input('name'));
        if ($name === '') {
            flash('error', 'Enter a brand name.');
            redirect('/admin/catalog#brands');
        }

        if ($id > 0) {
            db()->prepare('UPDATE brands SET name = ?, sort_order = ?, is_active = ? WHERE id = ?')
                ->execute([$name, (int) input('sort_order', 0), input('is_active') ? 1 : 0, $id]);
            audit('brand.updated', 'brand', $id);
            flash('success', 'Brand updated.');
        } else {
            $slug = $this->uniqueSlug('brands', $name);
            db()->prepare('INSERT INTO brands (name, slug, sort_order, is_active) VALUES (?, ?, ?, ?)')
                ->execute([$name, $slug, (int) input('sort_order', 0), input('is_active') ? 1 : 0]);
            audit('brand.created', 'brand', (int) db()->lastInsertId());
            flash('success', 'Brand added.');
        }

        redirect('/admin/catalog#brands');
    }

    public function deleteBrand(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('brands.manage');

        $stmt = db()->prepare('SELECT COUNT(*) FROM vehicles WHERE brand_id = ?');
        $stmt->execute([(int) $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            db()->prepare('UPDATE brands SET is_active = 0 WHERE id = ?')->execute([(int) $id]);
            flash('info', 'This brand has vehicles, so it was deactivated instead of deleted.');
        } else {
            db()->prepare('DELETE FROM brands WHERE id = ?')->execute([(int) $id]);
            flash('success', 'Brand deleted.');
        }

        audit('brand.deleted', 'brand', (int) $id);
        redirect('/admin/catalog#brands');
    }

    public function saveCountry(): void
    {
        Auth::requireAdminArea();
        require_permission('countries.manage');

        $id = (int) input('id', 0);
        $code = strtoupper(trim((string) input('code')));
        $name = trim((string) input('name'));

        if (strlen($code) !== 2 || $name === '') {
            flash('error', 'A country needs a two-letter code and a name.');
            redirect('/admin/catalog#countries');
        }

        if ($id > 0) {
            db()->prepare('UPDATE countries SET code = ?, name = ?, is_active = ?, sort_order = ? WHERE id = ?')
                ->execute([$code, $name, input('is_active') ? 1 : 0, (int) input('sort_order', 0), $id]);
            flash('success', 'Country updated.');
        } else {
            try {
                db()->prepare('INSERT INTO countries (code, name, is_active, sort_order) VALUES (?, ?, ?, ?)')
                    ->execute([$code, $name, input('is_active') ? 1 : 0, (int) input('sort_order', 0)]);
                flash('success', 'Country added.');
            } catch (Throwable) {
                flash('error', 'That country code already exists.');
            }
        }

        audit('country.saved', 'country', $id ?: null);
        redirect('/admin/catalog#countries');
    }

    public function saveModel(): void
    {
        Auth::requireAdminArea();
        require_permission('models.manage');

        $id = (int) input('id', 0);
        $brandId = (int) input('brand_id', 0);
        $name = trim((string) input('name'));

        if ($brandId <= 0 || $name === '') {
            flash('error', 'Choose a brand and enter a model name.');
            redirect('/admin/catalog#models');
        }

        try {
            if ($id > 0) {
                db()->prepare('UPDATE models SET brand_id = ?, name = ?, is_active = ? WHERE id = ?')
                    ->execute([$brandId, $name, input('is_active') ? 1 : 0, $id]);
            } else {
                db()->prepare('INSERT INTO models (brand_id, name, is_active) VALUES (?, ?, 1)')
                    ->execute([$brandId, $name]);
            }
            audit('model.saved', 'model', $id ?: null);
            flash('success', 'Model saved.');
        } catch (Throwable) {
            flash('error', 'That model already exists for this brand.');
        }

        redirect('/admin/catalog#models');
    }

    public function deleteModel(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('models.manage');

        $stmt = db()->prepare('SELECT COUNT(*) FROM vehicles WHERE model_id = ?');
        $stmt->execute([(int) $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            db()->prepare('UPDATE models SET is_active = 0 WHERE id = ?')->execute([(int) $id]);
            flash('info', 'This model is used by existing vehicles, so it was deactivated.');
        } else {
            db()->prepare('DELETE FROM models WHERE id = ?')->execute([(int) $id]);
            flash('success', 'Model deleted.');
        }

        audit('model.deleted', 'model', (int) $id);
        redirect('/admin/catalog#models');
    }
}
