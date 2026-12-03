<?php

declare(strict_types=1);

final class SellerController
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;

        $where = "s.verification_status = 'approved'";
        $params = [];
        if ($q !== '') {
            $where .= ' AND (s.company_name LIKE ? OR u.full_name LIKE ? OR u.city LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }

        $count = db()->prepare("SELECT COUNT(*) FROM sellers s JOIN users u ON u.id = s.user_id WHERE $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $stmt = db()->prepare(
            "SELECT s.*, u.full_name, u.city, u.created_at AS member_since, co.name AS country_name,
                    (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.id AND l.status = 'published' AND l.deleted_at IS NULL) AS active_listings
             FROM sellers s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN countries co ON co.id = u.country_id
             WHERE $where
             ORDER BY active_listings DESC, s.verified_at DESC
             LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
        );
        $stmt->execute($params);

        view('sellers/index', [
            'pageTitle' => 'Verified sellers — KUHANN',
            'metaDescription' => 'Browse verified dealers, companies and private sellers of heavy vehicles on KUHANN.',
            'canonical' => absolute_url('/sellers'),
            'sellers' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'q' => $q,
        ]);
    }

    public function show(string $id): void
    {
        $stmt = db()->prepare(
            'SELECT s.*, u.id AS user_id, u.full_name, u.city, u.created_at AS member_since, u.phone, u.email,
                    co.name AS country_name
             FROM sellers s
             JOIN users u ON u.id = s.user_id
             LEFT JOIN countries co ON co.id = u.country_id
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([(int) $id]);
        $seller = $stmt->fetch();

        if (!$seller) {
            abort(404);
        }

        $viewer = current_user();
        $isOwner = $viewer && (int) $viewer['id'] === (int) $seller['user_id'];
        $isStaff = is_admin();

        if ($seller['verification_status'] !== 'approved' && !$isOwner && !$isStaff) {
            abort(404);
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 12;

        $count = db()->prepare("SELECT COUNT(*) FROM listings WHERE seller_id = ? AND status = 'published' AND deleted_at IS NULL");
        $count->execute([(int) $seller['user_id']]);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $stmt = db()->prepare(
            'SELECT l.id FROM listings l WHERE l.seller_id = ? AND l.status = \'published\' AND l.deleted_at IS NULL
             ORDER BY l.published_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        $stmt->execute([(int) $seller['user_id']]);
        $ids = array_map(static fn (array $row) => (int) $row['id'], $stmt->fetchAll());

        view('sellers/show', [
            'pageTitle' => ($seller['company_name'] ?: $seller['full_name']) . ' — KUHANN seller',
            'metaDescription' => mb_substr(strip_tags((string) $seller['description']), 0, 155) ?: 'Seller profile on KUHANN.',
            'canonical' => absolute_url('/seller/' . $seller['id']),
            'seller' => $seller,
            'listings' => $ids ? ListingRepository::byIds($ids) : [],
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }
}
