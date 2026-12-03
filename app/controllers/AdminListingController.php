<?php

declare(strict_types=1);

final class AdminListingController
{
    private const STATUSES = ['draft', 'pending', 'published', 'rejected', 'reserved', 'sold', 'expired', 'suspended', 'removed'];

    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('listings.view');

        $status = (string) ($_GET['status'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $where = ['l.deleted_at IS NULL'];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'l.status = ?';
            $params[] = $status;
        } else {
            $status = '';
        }
        if ($q !== '') {
            $where[] = '(l.title LIKE ? OR u.full_name LIKE ? OR s.company_name LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        $whereSql = implode(' AND ', $where);

        $count = db()->prepare('SELECT COUNT(*) FROM listings l JOIN users u ON u.id = l.seller_id LEFT JOIN sellers s ON s.user_id = u.id WHERE ' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $sql = 'SELECT l.id, l.title, l.status, l.price, l.currency, l.is_featured, l.is_sample, l.created_at, l.published_at,
                       u.full_name AS seller_name, s.company_name, cat.name AS category_name, b.name AS brand_name,
                       (SELECT file_path FROM vehicle_images vi WHERE vi.listing_id = l.id ORDER BY vi.is_primary DESC, vi.sort_order LIMIT 1) AS image
                FROM listings l
                JOIN vehicles v ON v.id = l.vehicle_id
                JOIN brands b ON b.id = v.brand_id
                JOIN categories cat ON cat.id = v.category_id
                JOIN users u ON u.id = l.seller_id
                LEFT JOIN sellers s ON s.user_id = u.id
                WHERE ' . $whereSql . '
                ORDER BY l.created_at DESC
                LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage);
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        view('admin/listings', [
            'pageTitle' => 'Listings — KUHANN administration',
            'items' => $stmt->fetchAll(),
            'status' => $status,
            'q' => $q,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function show(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('listings.view');

        $listing = ListingRepository::find((int) $id);
        if (!$listing) {
            abort(404);
        }

        $stmt = db()->prepare(
            'SELECT h.*, u.full_name AS actor FROM listing_status_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.listing_id = ? ORDER BY h.created_at DESC, h.id DESC'
        );
        $stmt->execute([(int) $id]);

        view('admin/listing-show', [
            'pageTitle' => 'Moderate: ' . $listing['title'],
            'listing' => $listing,
            'images' => ListingRepository::images((int) $id),
            'history' => $stmt->fetchAll(),
        ]);
    }

    public function action(string $id): void
    {
        Auth::requireAdminArea();
        $actor = require_login();

        $listing = ListingRepository::find((int) $id);
        if (!$listing) {
            abort(404);
        }

        $action = (string) input('action');
        $newStatus = null;
        $note = '';

        switch ($action) {
            case 'approve':
                require_permission('listings.approve');
                $stmt = db()->prepare("UPDATE listings SET status = 'published', rejection_reason = NULL, published_at = COALESCE(published_at, NOW()) WHERE id = ?");
                $stmt->execute([(int) $id]);
                $newStatus = 'published';
                notify((int) $listing['seller_id'], 'listing', 'Listing approved', $listing['title'] . ' is now live on KUHANN.', '/dashboard/listings');
                break;

            case 'reject':
                require_permission('listings.approve');
                $reason = trim((string) input('reason'));
                if ($reason === '') {
                    flash('error', 'Add a rejection reason so the seller knows what to fix.');
                    redirect('/admin/listings/' . (int) $id);
                }
                db()->prepare("UPDATE listings SET status = 'rejected', rejection_reason = ? WHERE id = ?")
                    ->execute([mb_substr($reason, 0, 255), (int) $id]);
                notify((int) $listing['seller_id'], 'listing', 'Listing rejected', $reason, '/dashboard/listings/' . (int) $id . '/edit');
                $newStatus = 'rejected';
                $note = 'Rejected: ' . $reason;
                break;

            case 'suspend':
                require_permission('listings.edit');
                db()->prepare("UPDATE listings SET status = 'suspended' WHERE id = ?")->execute([(int) $id]);
                notify((int) $listing['seller_id'], 'listing', 'Listing suspended', 'A listing was suspended by KUHANN moderation.', '/dashboard/listings');
                $newStatus = 'suspended';
                $note = 'Suspended by moderation';
                break;

            case 'restore':
                require_permission('listings.edit');
                db()->prepare("UPDATE listings SET status = 'published', published_at = COALESCE(published_at, NOW()) WHERE id = ?")->execute([(int) $id]);
                notify((int) $listing['seller_id'], 'listing', 'Listing restored', 'Your listing is live again.', '/dashboard/listings');
                $newStatus = 'published';
                $note = 'Restored by moderation';
                break;

            case 'feature':
                require_permission('listings.feature');
                db()->prepare('UPDATE listings SET is_featured = 1 WHERE id = ?')->execute([(int) $id]);
                $newStatus = (string) $listing['status'];
                $note = 'Marked as featured';
                break;

            case 'unfeature':
                require_permission('listings.feature');
                db()->prepare('UPDATE listings SET is_featured = 0 WHERE id = ?')->execute([(int) $id]);
                $newStatus = (string) $listing['status'];
                $note = 'Removed from featured';
                break;

            case 'status':
                require_permission('listings.edit');
                $target = (string) input('status');
                if (!in_array($target, self::STATUSES, true)) {
                    flash('error', 'Unknown status.');
                    redirect('/admin/listings/' . (int) $id);
                }
                db()->prepare('UPDATE listings SET status = ? WHERE id = ?')->execute([$target, (int) $id]);
                if ($target === 'published' && !$listing['published_at']) {
                    db()->prepare('UPDATE listings SET published_at = NOW() WHERE id = ?')->execute([(int) $id]);
                }
                notify((int) $listing['seller_id'], 'listing', 'Listing status changed', 'Status is now ' . status_label($target) . '.', '/dashboard/listings');
                $newStatus = $target;
                $note = 'Status set to ' . status_label($target);
                break;

            default:
                flash('error', 'Unknown moderation action.');
                redirect('/admin/listings/' . (int) $id);
        }

        $stmt = db()->prepare('INSERT INTO listing_status_history (listing_id, from_status, to_status, note, changed_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([(int) $id, (string) $listing['status'], $newStatus, $note, (int) $actor['id']]);

        audit('listing.moderated', 'listing', (int) $id, ['action' => $action, 'to' => $newStatus]);
        flash('success', 'Listing updated.');
        redirect('/admin/listings/' . (int) $id);
    }
}
