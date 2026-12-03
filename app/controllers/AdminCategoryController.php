<?php

declare(strict_types=1);

final class AdminCategoryController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('categories.manage');

        $items = db()->query(
            "SELECT c.*, (SELECT COUNT(*) FROM vehicles v WHERE v.category_id = c.id) AS vehicle_count
             FROM categories c
             ORDER BY FIELD(c.nav_group, 'trucks', 'trailers', 'commercial'), c.sort_order, c.name"
        )->fetchAll();

        $edit = null;
        if ($editId = (int) ($_GET['edit'] ?? 0)) {
            $stmt = db()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$editId]);
            $edit = $stmt->fetch() ?: null;
        }

        view('admin/categories', [
            'pageTitle' => 'Category management — KUHANN administration',
            'items' => $items,
            'edit' => $edit,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdminArea();
        require_permission('categories.manage');

        $id = (int) input('id', 0);
        $name = trim((string) input('name'));
        $navGroup = (string) input('nav_group', 'trucks');

        if ($name === '') {
            flash('error', 'Enter a category name.');
            redirect('/admin/categories');
        }
        if (!in_array($navGroup, ['trucks', 'trailers', 'commercial'], true)) {
            $navGroup = 'trucks';
        }

        $image = null;
        if ($id > 0) {
            $stmt = db()->prepare('SELECT image FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $image = $stmt->fetchColumn() ?: null;
        }
        if (!empty($_FILES['image']['name'])) {
            try {
                $image = Uploader::storeImage($_FILES['image'], 'categories');
            } catch (RuntimeException $e) {
                flash('error', 'Category image: ' . $e->getMessage());
            }
        }

        if ($id > 0) {
            $stmt = db()->prepare(
                'UPDATE categories SET name = ?, nav_group = ?, image = ?, description = ?, sort_order = ?, is_active = ? WHERE id = ?'
            );
            $stmt->execute([
                $name,
                $navGroup,
                $image,
                trim((string) input('description')),
                (int) input('sort_order', 0),
                input('is_active') ? 1 : 0,
                $id,
            ]);
            audit('category.updated', 'category', $id);
            flash('success', 'Category updated.');
        } else {
            $stmt = db()->prepare(
                'INSERT INTO categories (name, slug, nav_group, image, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $this->uniqueSlug($name),
                $navGroup,
                $image,
                trim((string) input('description')),
                (int) input('sort_order', 0),
                input('is_active') ? 1 : 0,
            ]);
            audit('category.created', 'category', (int) db()->lastInsertId());
            flash('success', 'Category created.');
        }

        redirect('/admin/categories');
    }

    public function delete(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('categories.manage');

        $stmt = db()->prepare('SELECT COUNT(*) FROM vehicles WHERE category_id = ?');
        $stmt->execute([(int) $id]);

        if ((int) $stmt->fetchColumn() > 0) {
            db()->prepare('UPDATE categories SET is_active = 0 WHERE id = ?')->execute([(int) $id]);
            flash('info', 'This category has vehicles attached, so it was deactivated instead of deleted.');
        } else {
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int) $id]);
            flash('success', 'Category deleted.');
        }

        audit('category.deleted', 'category', (int) $id);
        redirect('/admin/categories');
    }

    private function uniqueSlug(string $name): string
    {
        $base = slugify($name);
        $slug = $base;
        $i = 1;
        $stmt = db()->prepare('SELECT 1 FROM categories WHERE slug = ? LIMIT 1');
        while (true) {
            $stmt->execute([$slug]);
            if (!$stmt->fetchColumn()) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }
}
