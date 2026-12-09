<?php

declare(strict_types=1);

final class HomeController
{
    public function index(): void
    {
        $featured = ListingRepository::featured(6);
        if (!$featured) {
            $featured = ListingRepository::latest(6);
        }

        $stats = db()->query(
            "SELECT
                (SELECT COUNT(*) FROM listings WHERE status = 'published' AND deleted_at IS NULL) AS listings,
                (SELECT COUNT(*) FROM sellers WHERE verification_status = 'approved') AS sellers,
                (SELECT COUNT(*) FROM countries WHERE is_active = 1) AS countries,
                (SELECT COUNT(*) FROM brands WHERE is_active = 1) AS brands"
        )->fetch();

        $categories = db()->query(
            "SELECT c.*, COUNT(l.id) AS listings_count
             FROM categories c
             LEFT JOIN vehicles v ON v.category_id = c.id
             LEFT JOIN listings l ON l.vehicle_id = v.id AND l.status = 'published' AND l.deleted_at IS NULL
             WHERE c.is_active = 1
             GROUP BY c.id
             ORDER BY c.sort_order, c.name"
        )->fetchAll();

        $brands = db()->query(
            "SELECT b.id, b.name, b.slug, COUNT(l.id) AS listings_count
             FROM brands b
             LEFT JOIN vehicles v ON v.brand_id = b.id
             LEFT JOIN listings l ON l.vehicle_id = v.id AND l.status = 'published' AND l.deleted_at IS NULL
             WHERE b.is_active = 1
             GROUP BY b.id
             ORDER BY listings_count DESC, b.sort_order, b.name
             LIMIT 12"
        )->fetchAll();

        $sellers = db()->query(
            "SELECT u.id, u.full_name, u.city, s.company_name, s.seller_type, s.verification_status,
                    co.name AS country_name, COUNT(l.id) AS active_listings
             FROM sellers s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN countries co ON co.id = u.country_id
             LEFT JOIN listings l ON l.seller_id = u.id AND l.status = 'published' AND l.deleted_at IS NULL
             WHERE s.verification_status = 'approved'
             GROUP BY s.id
             ORDER BY active_listings DESC, s.verified_at DESC
             LIMIT 4"
        )->fetchAll();

        $sections = [];
        foreach (db()->query('SELECT * FROM homepage_sections ORDER BY sort_order, id')->fetchAll() as $row) {
            $sections[$row['section_key']] = $row;
        }

        view('home', [
            'pageTitle' => setting('seo.home_title', 'KUHANN — International Heavy Vehicle Marketplace'),
            'metaDescription' => setting('seo.home_description', 'Buy and sell trucks, trailers and commercial vehicles worldwide on KUHANN, the independent heavy vehicle marketplace.'),
            'canonical' => absolute_url('/'),
            'featured' => $featured,
            'latest' => ListingRepository::latest(8),
            'stats' => $stats,
            'categories' => $categories,
            'brands' => $brands,
            'sellers' => $sellers,
            'sections' => $sections,
            'countries' => countries_list(),
        ]);
    }

    public function health(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        try {
            db()->query('SELECT 1');
            echo 'ok';
        } catch (Throwable) {
            http_response_code(503);
            echo 'database unavailable';
        }
    }
}
