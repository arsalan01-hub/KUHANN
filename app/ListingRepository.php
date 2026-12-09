<?php

declare(strict_types=1);

/**
 * Read model for marketplace listings. All queries are prepared statements and
 * only ever touch KUHANN's own database.
 */
final class ListingRepository
{
    private const SELECT_COLUMNS = '
        l.id, l.seller_id, l.vehicle_id, l.title, l.slug, l.price, l.currency, l.price_negotiable,
        l.description, l.notes, l.contact_name, l.contact_phone, l.contact_email, l.country_id,
        l.city, l.status, l.rejection_reason, l.is_featured, l.is_price_reduced, l.is_sample,
        l.views, l.published_at, l.expires_at, l.created_at, l.updated_at,
        v.category_id, v.brand_id, v.model_id, v.production_year, v.vehicle_condition, v.mileage,
        v.power_hp, v.power_kw, v.engine_capacity, v.fuel_type, v.gearbox, v.gears, v.euro_class,
        v.axles, v.axle_configuration, v.cab_type, v.body_type,
        c.name AS category_name, c.slug AS category_slug, c.nav_group,
        b.name AS brand_name, b.slug AS brand_slug,
        m.name AS model_name,
        u.full_name AS seller_name, u.created_at AS seller_since,
        s.company_name, s.seller_type, s.verification_status, s.logo AS seller_logo, s.id AS seller_profile_id,
        co.name AS country_name, co.code AS country_code,
        (SELECT vi.file_path FROM vehicle_images vi WHERE vi.listing_id = l.id ORDER BY vi.is_primary DESC, vi.sort_order ASC, vi.id ASC LIMIT 1) AS image,
        (SELECT COUNT(*) FROM vehicle_images vi2 WHERE vi2.listing_id = l.id) AS image_count';

    private const FROM_JOINS = '
        FROM listings l
        JOIN vehicles v ON v.id = l.vehicle_id
        JOIN categories c ON c.id = v.category_id
        JOIN brands b ON b.id = v.brand_id
        LEFT JOIN models m ON m.id = v.model_id
        JOIN users u ON u.id = l.seller_id
        LEFT JOIN sellers s ON s.user_id = u.id
        LEFT JOIN countries co ON co.id = l.country_id';

    /**
     * @return array{items: array<int, array>, total: int, page: int, pages: int, per_page: int}
     */
    public static function search(array $filters, int $page = 1, int $perPage = 12): array
    {
        [$where, $params] = self::buildWhere($filters);
        $whereSql = implode(' AND ', $where);

        $countStmt = db()->prepare('SELECT COUNT(*) ' . self::FROM_JOINS . ' WHERE ' . $whereSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . ' WHERE ' . $whereSql
            . ' ORDER BY ' . self::sortClause((string) ($filters['sort'] ?? 'newest'))
            . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    private static function buildWhere(array $f): array
    {
        $where = ["l.status = 'published'", 'l.deleted_at IS NULL'];
        $params = [];

        $add = static function (string $sql, mixed $value) use (&$where, &$params): void {
            $where[] = $sql;
            $params[] = $value;
        };

        if (!empty($f['q'])) {
            $where[] = '(l.title LIKE ? OR l.description LIKE ? OR b.name LIKE ? OR m.name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($f['category'])) {
            $add('c.slug = ?', $f['category']);
        }
        if (!empty($f['nav_group'])) {
            $add('c.nav_group = ?', $f['nav_group']);
        }
        if (!empty($f['brand'])) {
            $add('v.brand_id = ?', (int) $f['brand']);
        }
        if (!empty($f['model'])) {
            $add('v.model_id = ?', (int) $f['model']);
        }
        if (!empty($f['year_from'])) {
            $add('v.production_year >= ?', (int) $f['year_from']);
        }
        if (!empty($f['year_to'])) {
            $add('v.production_year <= ?', (int) $f['year_to']);
        }
        if (!empty($f['country'])) {
            $add('co.code = ?', $f['country']);
        }
        if (!empty($f['city'])) {
            $add('l.city LIKE ?', '%' . $f['city'] . '%');
        }
        if (!empty($f['condition'])) {
            $add('v.vehicle_condition = ?', $f['condition']);
        }
        if (!empty($f['seller_type'])) {
            $add('s.seller_type = ?', $f['seller_type']);
        }
        if (!empty($f['price_min'])) {
            $add('l.price >= ?', (float) $f['price_min']);
        }
        if (!empty($f['price_max'])) {
            $add('l.price <= ?', (float) $f['price_max']);
        }
        if (!empty($f['currency'])) {
            $add('l.currency = ?', $f['currency']);
        }
        if (!empty($f['mileage_min'])) {
            $add('v.mileage >= ?', (int) $f['mileage_min']);
        }
        if (!empty($f['mileage_max'])) {
            $add('v.mileage <= ?', (int) $f['mileage_max']);
        }
        if (!empty($f['power_hp_min'])) {
            $add('v.power_hp >= ?', (int) $f['power_hp_min']);
        }
        if (!empty($f['power_kw_min'])) {
            $add('v.power_kw >= ?', (int) $f['power_kw_min']);
        }
        if (!empty($f['capacity_min'])) {
            $add('v.engine_capacity >= ?', (int) $f['capacity_min']);
        }
        if (!empty($f['fuel'])) {
            $add('v.fuel_type = ?', $f['fuel']);
        }
        if (!empty($f['gearbox'])) {
            $add('v.gearbox = ?', $f['gearbox']);
        }
        if (!empty($f['gears_min'])) {
            $add('v.gears >= ?', (int) $f['gears_min']);
        }
        if (!empty($f['euro'])) {
            $add('v.euro_class = ?', $f['euro']);
        }
        if (!empty($f['axles_min'])) {
            $add('v.axles >= ?', (int) $f['axles_min']);
        }
        if (!empty($f['axle_configuration'])) {
            $add('v.axle_configuration = ?', $f['axle_configuration']);
        }
        if (!empty($f['cab'])) {
            $add('v.cab_type = ?', $f['cab']);
        }
        if (!empty($f['body'])) {
            $add('v.body_type = ?', $f['body']);
        }
        if (!empty($f['featured'])) {
            $where[] = 'l.is_featured = 1';
        }

        return [$where, $params];
    }

    private static function sortClause(string $sort): string
    {
        return match ($sort) {
            'oldest' => 'l.published_at ASC, l.id ASC',
            'price_asc' => 'l.price IS NULL, l.price ASC',
            'price_desc' => 'l.price IS NULL, l.price DESC',
            'mileage_asc' => 'v.mileage IS NULL, v.mileage ASC',
            'mileage_desc' => 'v.mileage IS NULL, v.mileage DESC',
            'year_desc' => 'v.production_year DESC, l.id DESC',
            'year_asc' => 'v.production_year ASC, l.id ASC',
            default => 'l.published_at DESC, l.id DESC',
        };
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare('SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . ' WHERE l.id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findPublished(int $id): ?array
    {
        $listing = self::find($id);
        if (!$listing || !in_array($listing['status'], ['published', 'reserved', 'sold'], true)) {
            return null;
        }
        return $listing;
    }

    public static function findPublishedBySlug(string $slug): ?array
    {
        $stmt = db()->prepare('SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . ' WHERE l.slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $listing = $stmt->fetch() ?: null;
        if (!$listing || !in_array($listing['status'], ['published', 'reserved', 'sold'], true)) {
            return null;
        }
        return $listing;
    }

    public static function images(int $listingId): array
    {
        $stmt = db()->prepare('SELECT * FROM vehicle_images WHERE listing_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
        $stmt->execute([$listingId]);
        return $stmt->fetchAll();
    }

    public static function featured(int $limit = 6): array
    {
        $stmt = db()->prepare(
            'SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . '
             WHERE l.status = \'published\' AND l.deleted_at IS NULL AND l.is_featured = 1
             ORDER BY l.published_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function latest(int $limit = 6): array
    {
        $stmt = db()->prepare(
            'SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . '
             WHERE l.status = \'published\' AND l.deleted_at IS NULL
             ORDER BY l.published_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function similar(array $listing, int $limit = 4): array
    {
        $stmt = db()->prepare(
            'SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . '
             WHERE l.status = \'published\' AND l.deleted_at IS NULL AND l.id <> ?
               AND (v.category_id = ? OR v.brand_id = ?)
             ORDER BY (v.category_id = ?) DESC, l.is_featured DESC, l.published_at DESC
             LIMIT ' . (int) $limit
        );
        $stmt->execute([(int) $listing['id'], (int) $listing['category_id'], (int) $listing['brand_id'], (int) $listing['category_id']]);
        return $stmt->fetchAll();
    }

    public static function byIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = db()->prepare(
            'SELECT ' . self::SELECT_COLUMNS . ' ' . self::FROM_JOINS . '
             WHERE l.id IN (' . $placeholders . ') AND l.status IN (\'published\',\'reserved\',\'sold\') AND l.deleted_at IS NULL'
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        // keep the requested order
        usort($rows, static function (array $a, array $b) use ($ids): int {
            return array_search((int) $a['id'], $ids, true) <=> array_search((int) $b['id'], $ids, true);
        });
        return $rows;
    }

    public static function incrementViews(int $id): void
    {
        $stmt = db()->prepare('UPDATE listings SET views = views + 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    public static function countPublishedBySeller(int $sellerId): int
    {
        $stmt = db()->prepare('SELECT COUNT(*) FROM listings WHERE seller_id = ? AND status = \'published\' AND deleted_at IS NULL');
        $stmt->execute([$sellerId]);
        return (int) $stmt->fetchColumn();
    }
}
