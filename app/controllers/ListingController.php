<?php

declare(strict_types=1);

final class ListingController
{
    private const FILTER_KEYS = [
        'q', 'category', 'brand', 'model', 'year_from', 'year_to', 'country', 'city', 'condition',
        'seller_type', 'price_min', 'price_max', 'currency', 'mileage_min', 'mileage_max',
        'power_hp_min', 'power_kw_min', 'capacity_min', 'fuel', 'gearbox', 'gears_min', 'euro',
        'axles_min', 'axle_configuration', 'cab', 'body', 'sort', 'featured', 'nav_group',
    ];

    public function index(): void
    {
        $path = request_path();
        $filters = $this->filtersFromRequest();

        if ($path === '/trucks') {
            $filters['nav_group'] = 'trucks';
        } elseif ($path === '/trailers') {
            $filters['nav_group'] = 'trailers';
        } elseif ($path === '/commercial-vehicles') {
            $filters['nav_group'] = 'commercial';
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = ListingRepository::search($filters, $page, (int) config('app.per_page'));

        $heading = 'All vehicles';
        $intro = 'Every published vehicle in the KUHANN database.';

        if (!empty($filters['q'])) {
            $heading = 'Results for "' . $filters['q'] . '"';
        }
        if (!empty($filters['nav_group'])) {
            $heading = ['trucks' => 'Trucks', 'trailers' => 'Trailers', 'commercial' => 'Commercial Vehicles'][$filters['nav_group']] ?? $heading;
            $intro = 'Heavy vehicles listed directly on KUHANN by authorised sellers.';
        }
        if (!empty($filters['category'])) {
            $stmt = db()->prepare('SELECT name, description FROM categories WHERE slug = ? LIMIT 1');
            $stmt->execute([$filters['category']]);
            if ($category = $stmt->fetch()) {
                $heading = $category['name'];
                if ($category['description']) {
                    $headingDescription = $category['description'];
                }
            }
        }

        view('listings/index', [
            'pageTitle' => ($heading ?? 'Vehicle search') . ' — KUHANN',
            'metaDescription' => 'Browse ' . ($heading ?? 'heavy vehicles') . ' on KUHANN. Filter by brand, year, price, mileage, axle configuration and more.',
            'canonical' => absolute_url(request_path()),
            'heading' => $heading ?? 'All vehicles',
            'headingDescription' => $headingDescription ?? null,
            'result' => $result,
            'filters' => $filters,
            'categories' => nav_categories(),
            'brands' => brands_list(),
            'countries' => countries_list(),
            'navGroup' => $filters['nav_group'] ?? null,
        ]);
    }

    public function category(string $slug): void
    {
        $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $category = $stmt->fetch();
        if (!$category) {
            abort(404);
        }

        $_GET['category'] = $slug;
        $filters = $this->filtersFromRequest();
        $result = ListingRepository::search($filters, max(1, (int) ($_GET['page'] ?? 1)), (int) config('app.per_page'));
        $result = ListingRepository::search($filters, max(1, (int) ($_GET['page'] ?? 1)), (int) config('app.per_page'));

        view('listings/index', [
            'pageTitle' => $category['name'] . ' for sale — KUHANN',
            'metaDescription' => 'Browse ' . $category['name'] . ' listings on KUHANN.',
            'canonical' => absolute_url('/category/' . $category['slug']),
            'heading' => $category['name'],
            'headingDescription' => $category['description'],
            'result' => $result,
            'filters' => $filters,
            'categories' => nav_categories(),
            'brands' => brands_list(),
            'countries' => countries_list(),
            'navGroup' => $category['nav_group'],
        ]);
    }

    public function show(string $id, string $slug): void
    {
        $listing = ListingRepository::findPublished((int) $id);
        if (!$listing) {
            abort(404);
        }

        if ($slug !== $listing['slug']) {
            redirect('/vehicle/' . $listing['id'] . '-' . $listing['slug'], 301);
        }

        $user = current_user();
        if (!$user || (int) $user['id'] !== (int) $listing['seller_id']) {
            ListingRepository::incrementViews((int) $listing['id']);
        }

        $images = ListingRepository::images((int) $listing['id']);

        $isFavorite = false;
        $conversationId = null;
        if ($user) {
            $stmt = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND listing_id = ?');
            $stmt->execute([(int) $user['id'], (int) $listing['id']]);
            $isFavorite = (bool) $stmt->fetchColumn();

            $stmt = db()->prepare('SELECT id FROM conversations WHERE listing_id = ? AND buyer_id = ? LIMIT 1');
            $stmt->execute([(int) $listing['id'], (int) $user['id']]);
            $conversationId = $stmt->fetchColumn() ?: null;
        }

        $sellerListings = db()->prepare(
            'SELECT COUNT(*) FROM listings WHERE seller_id = ? AND status = \'published\' AND deleted_at IS NULL AND id <> ?'
        );
        $sellerListings->execute([(int) $listing['seller_id'], (int) $listing['id']]);

        $sellerSince = db()->prepare('SELECT created_at FROM users WHERE id = ?');
        $sellerSince->execute([(int) $listing['seller_id']]);

        view('listings/show', [
            'pageTitle' => $listing['title'] . ' — KUHANN',
            'metaDescription' => mb_substr(strip_tags((string) ($listing['description'] ?: $listing['title'])), 0, 155),
            'canonical' => absolute_url('/vehicle/' . $listing['id'] . '-' . $listing['slug']),
            'ogImage' => $listing['image'] ? absolute_url($listing['image']) : null,
            'ogType' => 'product',
            'listing' => $listing,
            'images' => $images,
            'isFavorite' => $isFavorite,
            'conversationId' => $conversationId,
            'similar' => ListingRepository::similar($listing, 4),
            'sellerActiveListings' => (int) $sellerListings->fetchColumn(),
            'sellerSince' => (string) $sellerSince->fetchColumn(),
            'inCompare' => compare_contains((int) $listing['id']),
        ]);
    }

    public function compare(): void
    {
        $items = ListingRepository::byIds(compare_ids());

        view('listings/compare', [
            'pageTitle' => 'Compare vehicles — KUHANN',
            'metaDescription' => 'Compare up to four commercial vehicles side by side on KUHANN.',
            'canonical' => absolute_url('/compare'),
            'items' => $items,
        ]);
    }

    public function compareAdd(): void
    {
        $id = (int) input('listing_id', 0);
        $listing = $id ? ListingRepository::findPublished($id) : null;
        if (!$listing) {
            flash('error', 'That vehicle is no longer available.');
            back();
        }

        $ids = compare_ids();
        if (!in_array($id, $ids, true)) {
            if (count($ids) >= 4) {
                flash('error', 'You can compare up to four vehicles. Remove one first.');
                back();
            }
            $ids[] = $id;
            $_SESSION['compare'] = $ids;

            $user = current_user();
            if ($user) {
                $stmt = db()->prepare('INSERT IGNORE INTO comparisons (user_id, listing_id) VALUES (?, ?)');
                $stmt->execute([(int) $user['id'], $id]);
            }
        }

        flash('success', 'Added to comparison.');
        back('/compare');
    }

    public function compareRemove(): void
    {
        $id = (int) input('listing_id', 0);
        $_SESSION['compare'] = array_values(array_filter(compare_ids(), static fn ($v) => $v !== $id));

        $user = current_user();
        if ($user) {
            $stmt = db()->prepare('DELETE FROM comparisons WHERE user_id = ? AND listing_id = ?');
            $stmt->execute([(int) $user['id'], $id]);
        }

        flash('success', 'Removed from comparison.');
        back('/compare');
    }

    public function compareClear(): void
    {
        $_SESSION['compare'] = [];
        $user = current_user();
        if ($user) {
            $stmt = db()->prepare('DELETE FROM comparisons WHERE user_id = ?');
            $stmt->execute([(int) $user['id']]);
        }
        flash('success', 'Comparison cleared.');
        redirect('/compare');
    }

    public function models(): void
    {
        $brandId = (int) ($_GET['brand_id'] ?? 0);
        $stmt = db()->prepare('SELECT id, name FROM models WHERE brand_id = ? AND is_active = 1 ORDER BY name');
        $stmt->execute([$brandId]);
        json_response(['models' => $stmt->fetchAll()]);
    }

    private function filtersFromRequest(): array
    {
        $filters = [];
        foreach (self::FILTER_KEYS as $key) {
            $value = $_GET[$key] ?? '';
            if (is_string($value)) {
                $value = trim($value);
            }
            if ($value === '' || $value === null) {
                continue;
            }
            $filters[$key] = $value;
        }
        return $filters;
    }
}
