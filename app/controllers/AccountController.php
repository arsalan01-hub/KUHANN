<?php

declare(strict_types=1);

final class AccountController
{
    public function dashboard(): void
    {
        $user = require_login();

        $counts = [
            'favorites' => $this->scalar('SELECT COUNT(*) FROM favorites WHERE user_id = ?', [(int) $user['id']]),
            'saved_searches' => $this->scalar('SELECT COUNT(*) FROM saved_searches WHERE user_id = ?', [(int) $user['id']]),
            'inquiries' => $this->scalar('SELECT COUNT(*) FROM inquiries WHERE sender_id = ?', [(int) $user['id']]),
            'comparisons' => $this->scalar('SELECT COUNT(*) FROM comparisons WHERE user_id = ?', [(int) $user['id']]),
            'unread_messages' => $this->scalar(
                'SELECT COUNT(*) FROM messages m
                 JOIN conversations c ON c.id = m.conversation_id
                 WHERE m.is_read = 0 AND m.sender_id <> ? AND (c.buyer_id = ? OR c.seller_id = ?)',
                [(int) $user['id'], (int) $user['id'], (int) $user['id']]
            ),
        ];

        $stmt = db()->prepare('SELECT id, title, type, body, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
        $stmt->execute([(int) $user['id']]);

        $favorites = $this->favoriteListings((int) $user['id'], 4);

        view('account/dashboard', [
            'pageTitle' => 'My account — KUHANN',
            'canonical' => absolute_url('/account'),
            'counts' => $counts,
            'notifications' => $stmt->fetchAll(),
            'favorites' => $favorites,
        ]);
    }

    public function favorites(): void
    {
        $user = require_login();

        view('account/favorites', [
            'pageTitle' => 'Favourites — KUHANN',
            'canonical' => absolute_url('/account/favorites'),
            'items' => $this->favoriteListings((int) $user['id'], 100),
        ]);
    }

    public function toggleFavorite(): void
    {
        $user = require_login();
        $listingId = (int) input('listing_id', 0);

        $listing = $listingId ? ListingRepository::findPublished($listingId) : null;
        if (!$listing) {
            flash('error', 'That vehicle is no longer available.');
            back();
        }

        $stmt = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND listing_id = ?');
        $stmt->execute([(int) $user['id'], $listingId]);

        if ($stmt->fetchColumn()) {
            $stmt = db()->prepare('DELETE FROM favorites WHERE user_id = ? AND listing_id = ?');
            $stmt->execute([(int) $user['id'], $listingId]);
            flash('success', 'Removed from favourites.');
        } else {
            $stmt = db()->prepare('INSERT IGNORE INTO favorites (user_id, listing_id) VALUES (?, ?)');
            $stmt->execute([(int) $user['id'], $listingId]);
            flash('success', 'Saved to favourites.');
        }

        back();
    }

    public function savedSearches(): void
    {
        $user = require_login();
        $stmt = db()->prepare('SELECT * FROM saved_searches WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([(int) $user['id']]);

        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $row['params'] = json_decode((string) $row['params_json'], true) ?: [];
            $row['url'] = '/search' . ($row['params'] ? '?' . http_build_query($row['params']) : '');
            $items[] = $row;
        }

        view('account/saved-searches', [
            'pageTitle' => 'Saved searches — KUHANN',
            'canonical' => absolute_url('/account/saved-searches'),
            'items' => $items,
            'currentQuery' => $_GET,
        ]);
    }

    public function saveSearch(): void
    {
        $user = require_login();
        $name = trim((string) input('name'));
        $params = $_POST['params'] ?? '';

        $filters = [];
        if (is_string($params)) {
            parse_str($params, $filters);
        } elseif (is_array($params)) {
            $filters = $params;
        }
        unset($filters['_token'], $filters['name'], $filters['page']);

        if ($name === '') {
            $name = 'Search ' . date('d M Y');
        }
        if (mb_strlen($name) > 120) {
            $name = mb_substr($name, 0, 120);
        }

        $stmt = db()->prepare('INSERT INTO saved_searches (user_id, name, params_json) VALUES (?, ?, ?)');
        $stmt->execute([(int) $user['id'], $name, json_encode($filters, JSON_UNESCAPED_UNICODE)]);

        flash('success', 'Search saved. You can run it again from your account.');
        back('/account/saved-searches');
    }

    public function deleteSavedSearch(string $id): void
    {
        $user = require_login();
        $stmt = db()->prepare('DELETE FROM saved_searches WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) $id, (int) $user['id']]);

        flash('success', 'Saved search deleted.');
        redirect('/account/saved-searches');
    }

    public function renameSavedSearch(string $id): void
    {
        $user = require_login();
        $name = trim((string) input('name'));
        if ($name === '') {
            flash('error', 'Enter a name for the saved search.');
            redirect('/account/saved-searches');
        }

        $stmt = db()->prepare('UPDATE saved_searches SET name = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([mb_substr($name, 0, 120), (int) $id, (int) $user['id']]);

        flash('success', 'Saved search renamed.');
        redirect('/account/saved-searches');
    }

    public function inquiries(): void
    {
        $user = require_login();
        $stmt = db()->prepare(
            'SELECT i.*, l.title, l.slug, l.id AS listing_id,
                    (SELECT file_path FROM vehicle_images vi WHERE vi.listing_id = l.id ORDER BY vi.is_primary DESC, vi.sort_order LIMIT 1) AS image
             FROM inquiries i
             JOIN listings l ON l.id = i.listing_id
             WHERE i.sender_id = ?
             ORDER BY i.created_at DESC'
        );
        $stmt->execute([(int) $user['id']]);

        view('account/inquiries', [
            'pageTitle' => 'My inquiries — KUHANN',
            'canonical' => absolute_url('/account/inquiries'),
            'items' => $stmt->fetchAll(),
        ]);
    }

    public function storeInquiry(): void
    {
        $user = require_login();
        $listingId = (int) input('listing_id', 0);
        $listing = $listingId ? ListingRepository::findPublished($listingId) : null;

        if (!$listing) {
            flash('error', 'That vehicle is no longer available.');
            redirect('/trucks');
        }
        if ((int) $listing['seller_id'] === (int) $user['id']) {
            flash('error', 'You cannot send an inquiry about your own listing.');
            back();
        }

        $name = trim((string) input('name', $user['full_name']));
        $email = trim((string) input('email', $user['email']));
        $phone = trim((string) input('phone', $user['phone']));
        $message = trim((string) input('message'));

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (mb_strlen($message) < 10) {
            $errors['message'] = 'Write at least 10 characters so the seller can help.';
        }

        if ($errors) {
            remember_errors($errors);
            remember_old(['name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message]);
            flash('error', 'Please review the inquiry form.');
            redirect('/vehicle/' . $listing['id'] . '-' . $listing['slug'] . '#inquiry');
        }

        // simple abuse guard: max 5 inquiries per hour per account
        $stmt = db()->prepare('SELECT COUNT(*) FROM inquiries WHERE sender_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $stmt->execute([(int) $user['id']]);
        if ((int) $stmt->fetchColumn() >= 5) {
            flash('error', 'You have sent several inquiries in the last hour. Please wait before sending more.');
            back();
        }

        $stmt = db()->prepare(
            'INSERT INTO inquiries (listing_id, sender_id, seller_id, name, email, phone, message)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([(int) $listing['id'], (int) $user['id'], (int) $listing['seller_id'], $name, $email, $phone, mb_substr($message, 0, 4000)]);

        notify(
            (int) $listing['seller_id'],
            'inquiry',
            'New inquiry: ' . $listing['title'],
            $name . ' sent an inquiry about your listing.',
            '/dashboard/inquiries'
        );

        $stmt = db()->prepare('SELECT email FROM users WHERE id = ?');
        $stmt->execute([(int) $listing['seller_id']]);
        $sellerEmail = (string) $stmt->fetchColumn();
        if ($sellerEmail !== '') {
            mail_send($sellerEmail, 'New inquiry: ' . $listing['title'], implode("\n", [
                $name . ' <' . $email . '>' . ($phone !== '' ? ' · ' . $phone : '') . ' sent an inquiry.',
                '',
                'Listing: ' . $listing['title'],
                '',
                $message,
            ]));
        }

        audit('inquiry.created', 'listing', (int) $listing['id'], ['from' => (int) $user['id']]);

        flash('success', 'Your inquiry was sent to the seller.');
        redirect('/vehicle/' . $listing['id'] . '-' . $listing['slug']);
    }

    public function storeReport(): void
    {
        $user = require_login();
        $listingId = (int) input('listing_id', 0);
        $messageId = (int) input('message_id', 0);
        $reason = trim((string) input('reason'));
        $details = trim((string) input('details'));

        if ($listingId === 0 && $messageId === 0) {
            flash('error', 'Nothing was reported.');
            back();
        }
        if ($reason === '') {
            flash('error', 'Choose a reason for the report.');
            back();
        }

        $stmt = db()->prepare('INSERT INTO reports (reporter_id, listing_id, message_id, reason, details) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([
            (int) $user['id'],
            $listingId ?: null,
            $messageId ?: null,
            mb_substr($reason, 0, 120),
            mb_substr($details, 0, 2000),
        ]);

        audit('report.created', 'listing', $listingId ?: null, ['reason' => $reason]);

        flash('success', 'Thank you. Our moderation team will review this report.');
        back();
    }

    public function profile(): void
    {
        $user = require_login();

        view('account/profile', [
            'pageTitle' => 'Profile settings — KUHANN',
            'canonical' => absolute_url('/account/profile'),
            'countries' => countries_list(),
        ]);
    }

    public function updateProfile(): void
    {
        $user = require_login();
        $fullName = trim((string) input('full_name'));
        $phone = trim((string) input('phone'));
        $city = trim((string) input('city'));
        $countryId = input_int('country_id');

        if (mb_strlen($fullName) < 2) {
            flash('error', 'Enter your full name.');
            back();
        }

        $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ?, city = ?, country_id = ? WHERE id = ?');
        $stmt->execute([$fullName, $phone, $city, $countryId ?: null, (int) $user['id']]);

        if ($user['role'] === 'buyer') {
            $bio = trim((string) input('bio'));
            $stmt = db()->prepare(
                'INSERT INTO buyer_profiles (user_id, bio) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE bio = VALUES(bio)'
            );
            $stmt->execute([(int) $user['id'], mb_substr($bio, 0, 500)]);
        }

        audit('profile.updated', 'user', (int) $user['id']);
        flash('success', 'Profile updated.');
        back();
    }

    public function changePassword(): void
    {
        $user = require_login();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['password'] ?? '');

        if (!password_verify($current, (string) $user['password_hash'])) {
            flash('error', 'Your current password is not correct.');
            back();
        }
        if (strlen($new) < 8) {
            flash('error', 'The new password must be at least 8 characters.');
            back();
        }
        if ($new !== (string) ($_POST['password_confirmation'] ?? '')) {
            flash('error', 'The new passwords do not match.');
            back();
        }

        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);

        audit('password.changed', 'user', (int) $user['id']);
        notify((int) $user['id'], 'security', 'Your password was changed', 'If this was not you, contact KUHANN support immediately.', '/account/profile');

        flash('success', 'Password updated.');
        back();
    }

    private function scalar(string $sql, array $params): int
    {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function favoriteListings(int $userId, int $limit): array
    {
        $stmt = db()->prepare(
            'SELECT l.id FROM favorites f JOIN listings l ON l.id = f.listing_id
             WHERE f.user_id = ? AND l.deleted_at IS NULL
             ORDER BY f.created_at DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$userId]);
        $ids = array_map(static fn (array $row) => (int) $row['id'], $stmt->fetchAll());
        return $ids ? ListingRepository::byIds($ids) : [];
    }
}
