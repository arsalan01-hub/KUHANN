<?php

declare(strict_types=1);

final class AdminSellerController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('sellers.verify');

        $status = (string) ($_GET['status'] ?? '');
        $where = '1 = 1';
        $params = [];

        if (in_array($status, ['pending', 'approved', 'rejected', 'suspended'], true)) {
            $where = 's.verification_status = ?';
            $params[] = $status;
        } else {
            $status = '';
        }

        $sql = 'SELECT s.*, u.full_name, u.email, u.phone, u.city, u.created_at AS registered_at, co.name AS country_name,
                       (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.id AND l.deleted_at IS NULL) AS listing_count
                FROM sellers s
                JOIN users u ON u.id = s.user_id
                LEFT JOIN countries co ON co.id = u.country_id
                WHERE ' . $where . '
                ORDER BY FIELD(s.verification_status, \'pending\', \'approved\', \'rejected\', \'suspended\'), s.created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        view('admin/sellers', [
            'pageTitle' => 'Seller verification — KUHANN administration',
            'sellers' => $stmt->fetchAll(),
            'status' => $status,
        ]);
    }

    public function verify(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('sellers.verify');

        $action = (string) input('action');
        $note = trim((string) input('note'));
        $map = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended', 'pending' => 'pending'];

        if (!isset($map[$action])) {
            flash('error', 'Unknown verification action.');
            redirect('/admin/sellers');
        }

        $stmt = db()->prepare('SELECT s.*, u.full_name FROM sellers s JOIN users u ON u.id = s.user_id WHERE s.id = ? LIMIT 1');
        $stmt->execute([(int) $id]);
        $seller = $stmt->fetch();
        if (!$seller) {
            abort(404);
        }

        $target = $map[$action];
        $stmt = db()->prepare('UPDATE sellers SET verification_status = ?, verification_note = ?, verified_at = ? WHERE id = ?');
        $stmt->execute([$target, mb_substr($note, 0, 255), $target === 'approved' ? date('Y-m-d H:i:s') : null, (int) $id]);

        notify(
            (int) $seller['user_id'],
            'seller',
            'Seller account ' . status_label($target),
            $note !== '' ? $note : 'Your company verification status changed.',
            '/dashboard/profile'
        );

        audit('seller.verified', 'seller', (int) $id, ['to' => $target]);
        flash('success', 'Seller status updated to ' . strtolower(status_label($target)) . '.');
        redirect('/admin/sellers');
    }
}
