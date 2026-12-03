<?php

declare(strict_types=1);

final class AdminDashboardController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('dashboard.view');

        $stats = db()->query(
            "SELECT
                (SELECT COUNT(*) FROM listings WHERE deleted_at IS NULL) AS total_listings,
                (SELECT COUNT(*) FROM listings WHERE status = 'published' AND deleted_at IS NULL) AS active_listings,
                (SELECT COUNT(*) FROM listings WHERE status = 'pending' AND deleted_at IS NULL) AS pending_listings,
                (SELECT COUNT(*) FROM listings WHERE status = 'sold' AND deleted_at IS NULL) AS sold_listings,
                (SELECT COUNT(*) FROM users WHERE role IN ('superadmin','admin','manager','staff') AND deleted_at IS NULL) AS staff_users,
                (SELECT COUNT(*) FROM users WHERE role = 'seller' AND deleted_at IS NULL) AS sellers,
                (SELECT COUNT(*) FROM sellers WHERE verification_status = 'approved') AS verified_sellers,
                (SELECT COUNT(*) FROM users WHERE role = 'buyer' AND deleted_at IS NULL) AS buyers,
                (SELECT COUNT(*) FROM inquiries) AS inquiries,
                (SELECT COUNT(*) FROM messages WHERE deleted_at IS NULL) AS messages,
                (SELECT COUNT(*) FROM reports WHERE status = 'open') AS open_reports"
        )->fetch();

        $recent = db()->query(
            'SELECT a.*, u.full_name AS user_name FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT 12'
        )->fetchAll();

        $pending = db()->query(
            "SELECT l.id, l.title, l.status, l.price, l.currency, l.created_at,
                    u.full_name AS seller_name, s.company_name
             FROM listings l
             JOIN users u ON u.id = l.seller_id
             LEFT JOIN sellers s ON s.user_id = u.id
             WHERE l.status = 'pending' AND l.deleted_at IS NULL
             ORDER BY l.created_at ASC LIMIT 6"
        )->fetchAll();

        view('admin/dashboard', [
            'pageTitle' => 'Administration — KUHANN',
            'stats' => $stats,
            'recent' => $recent,
            'pendingListings' => $pending,
        ], 'layouts/admin');
    }
}
