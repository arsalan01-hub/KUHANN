<?php

declare(strict_types=1);

final class SellerDashboardController
{
    private const MAX_IMAGES = 15;

    public function index(): void
    {
        $user = $this->requireSeller();

        $stmt = db()->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'published'), 0) AS published,
                    COALESCE(SUM(status = 'pending'), 0) AS pending,
                    COALESCE(SUM(status = 'draft'), 0) AS draft,
                    COALESCE(SUM(status = 'sold'), 0) AS sold,
                    COALESCE(SUM(views), 0) AS views
             FROM listings WHERE seller_id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([(int) $user['id']]);
        $counts = $stmt->fetch() ?: [];

        $stmt = db()->prepare('SELECT COUNT(*) FROM inquiries WHERE seller_id = ?');
        $stmt->execute([(int) $user['id']]);
        $counts['inquiries'] = (int) $stmt->fetchColumn();

        $stmt = db()->prepare(
            'SELECT l.id, l.title, l.status, l.price, l.currency, l.views, l.created_at, l.slug,
                    (SELECT file_path FROM vehicle_images vi WHERE vi.listing_id = l.id ORDER BY vi.is_primary DESC, vi.sort_order LIMIT 1) AS image
             FROM listings l WHERE l.seller_id = ? AND l.deleted_at IS NULL
             ORDER BY l.created_at DESC LIMIT 5'
        );
        $stmt->execute([(int) $user['id']]);
        $recentListings = $stmt->fetchAll();

        $stmt = db()->prepare(
            'SELECT i.*, l.title FROM inquiries i JOIN listings l ON l.id = i.listing_id
             WHERE i.seller_id = ? ORDER BY i.created_at DESC LIMIT 5'
        );
        $stmt->execute([(int) $user['id']]);

        view('seller/dashboard', [
            'pageTitle' => 'Seller dashboard — KUHANN',
            'canonical' => absolute_url('/dashboard'),
            'counts' => $counts,
            'recentListings' => $recentListings,
            'inquiries' => $stmt->fetchAll(),
            'seller' => Auth::sellerProfile(),
        ]);
    }

    public function listings(): void
    {
        $user = $this->requireSeller();
        $status = (string) ($_GET['status'] ?? '');
        $allowed = ['draft', 'pending', 'published', 'rejected', 'reserved', 'sold', 'suspended', 'removed', 'expired'];

        $sql = 'SELECT l.*, v.production_year, b.name AS brand_name, m.name AS model_name, c.name AS category_name,
                       (SELECT file_path FROM vehicle_images vi WHERE vi.listing_id = l.id ORDER BY vi.is_primary DESC, vi.sort_order LIMIT 1) AS image
                FROM listings l
                JOIN vehicles v ON v.id = l.vehicle_id
                JOIN brands b ON b.id = v.brand_id
                LEFT JOIN models m ON m.id = v.model_id
                JOIN categories c ON c.id = v.category_id
                WHERE l.seller_id = ? AND l.deleted_at IS NULL';
        $params = [(int) $user['id']];

        if (in_array($status, $allowed, true)) {
            $sql .= ' AND l.status = ?';
            $params[] = $status;
        } else {
            $status = '';
        }

        $sql .= ' ORDER BY l.created_at DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        view('seller/listings', [
            'pageTitle' => 'My listings — KUHANN',
            'canonical' => absolute_url('/dashboard/listings'),
            'items' => $stmt->fetchAll(),
            'status' => $status,
            'seller' => Auth::sellerProfile(),
        ]);
    }

    public function create(): void
    {
        $this->requireSeller();

        view('seller/form', [
            'pageTitle' => 'Create a listing — KUHANN',
            'canonical' => absolute_url('/dashboard/listings/create'),
            'listing' => null,
            'images' => [],
            'categories' => $this->categoriesFlat(),
            'brands' => brands_list(),
            'countries' => countries_list(),
            'seller' => Auth::sellerProfile(),
        ]);
    }

    public function store(): void
    {
        $user = $this->requireSeller();
        $data = $this->payload();
        $errors = $this->validate($data, false);

        if ($errors) {
            remember_old($_POST);
            remember_errors($errors);
            flash('error', 'Please review the highlighted fields.');
            redirect('/dashboard/listings/create');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO vehicles (category_id, brand_id, model_id, production_year, vehicle_condition, mileage,
                    power_hp, power_kw, engine_capacity, fuel_type, gearbox, gears, euro_class, axles,
                    axle_configuration, cab_type, body_type)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $data['category_id'], $data['brand_id'], $data['model_id'], $data['production_year'],
                $data['vehicle_condition'], $data['mileage'], $data['power_hp'], $data['power_kw'],
                $data['engine_capacity'], $data['fuel_type'], $data['gearbox'], $data['gears'],
                $data['euro_class'], $data['axles'], $data['axle_configuration'], $data['cab_type'],
                $data['body_type'],
            ]);
            $vehicleId = (int) $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO listings (seller_id, vehicle_id, title, slug, price, currency, price_negotiable,
                    description, notes, contact_name, contact_phone, contact_email, country_id, city, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $user['id'], $vehicleId, $data['title'], $this->uniqueSlug($data['title']),
                $data['price'], $data['currency'], $data['price_negotiable'], $data['description'],
                $data['notes'], $data['contact_name'], $data['contact_phone'], $data['contact_email'],
                $data['country_id'], $data['city'], 'draft',
            ]);
            $listingId = (int) $pdo->lastInsertId();

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'The listing could not be saved. Please try again.');
            remember_old($_POST);
            redirect('/dashboard/listings/create');
        }

        $this->history($listingId, null, 'draft', 'Listing created', (int) $user['id']);
        audit('listing.created', 'listing', $listingId);

        flash('success', 'Draft saved. Upload photos, then submit the listing for review.');
        redirect('/dashboard/listings/' . $listingId . '/edit');
    }

    public function edit(string $id): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);

        view('seller/form', [
            'pageTitle' => 'Edit listing — KUHANN',
            'canonical' => absolute_url('/dashboard/listings/' . $listing['id'] . '/edit'),
            'listing' => $listing,
            'images' => ListingRepository::images((int) $listing['id']),
            'categories' => $this->categoriesFlat(),
            'brands' => brands_list(),
            'countries' => countries_list(),
            'seller' => Auth::sellerProfile(),
        ]);
    }

    public function update(string $id): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);
        $data = $this->payload();
        $errors = $this->validate($data, false);

        if ($errors) {
            remember_old($_POST);
            remember_errors($errors);
            flash('error', 'Please review the highlighted fields.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE vehicles SET category_id = ?, brand_id = ?, model_id = ?, production_year = ?,
                    vehicle_condition = ?, mileage = ?, power_hp = ?, power_kw = ?, engine_capacity = ?,
                    fuel_type = ?, gearbox = ?, gears = ?, euro_class = ?, axles = ?,
                    axle_configuration = ?, cab_type = ?, body_type = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $data['category_id'], $data['brand_id'], $data['model_id'], $data['production_year'],
                $data['vehicle_condition'], $data['mileage'], $data['power_hp'], $data['power_kw'],
                $data['engine_capacity'], $data['fuel_type'], $data['gearbox'], $data['gears'],
                $data['euro_class'], $data['axles'], $data['axle_configuration'], $data['cab_type'],
                $data['body_type'], (int) $listing['vehicle_id'],
            ]);

            $stmt = $pdo->prepare(
                'UPDATE listings SET title = ?, price = ?, currency = ?, price_negotiable = ?, description = ?,
                    notes = ?, contact_name = ?, contact_phone = ?, contact_email = ?, country_id = ?, city = ?
                 WHERE id = ? AND seller_id = ?'
            );
            $stmt->execute([
                $data['title'], $data['price'], $data['currency'], $data['price_negotiable'],
                $data['description'], $data['notes'], $data['contact_name'], $data['contact_phone'],
                $data['contact_email'], $data['country_id'], $data['city'], (int) $listing['id'], (int) $user['id'],
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'The listing could not be saved. Please try again.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        audit('listing.updated', 'listing', (int) $listing['id']);
        flash('success', 'Listing saved.');
        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function submit(string $id): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);

        if (!in_array($listing['status'], ['draft', 'rejected'], true)) {
            flash('error', 'Only draft or rejected listings can be submitted for review.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $errors = $this->validate($this->payloadFromListing($listing), true);
        $imageCount = count(ListingRepository::images((int) $listing['id']));
        if ($imageCount === 0) {
            $errors['images'] = 'Add at least one photo before submitting.';
        }

        if ($errors) {
            foreach ($errors as $message) {
                flash('error', $message);
            }
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $stmt = db()->prepare("UPDATE listings SET status = 'pending', rejection_reason = NULL WHERE id = ? AND seller_id = ?");
        $stmt->execute([(int) $listing['id'], (int) $user['id']]);

        $this->history((int) $listing['id'], (string) $listing['status'], 'pending', 'Submitted for review', (int) $user['id']);
        audit('listing.submitted', 'listing', (int) $listing['id']);
        notify((int) $user['id'], 'listing', 'Listing submitted for review', $listing['title'] . ' is waiting for moderation.', '/dashboard/listings');

        foreach ($this->moderators() as $moderatorId) {
            notify($moderatorId, 'listing', 'Listing awaiting review', $listing['title'] . ' was submitted by a seller.', '/admin/listings?status=pending');
        }

        flash('success', 'Listing submitted. Our team will review it shortly.');
        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function changeStatus(string $id): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);
        $target = (string) input('status');

        $allowed = [
            'published' => ['reserved', 'sold', 'removed'],
            'reserved' => ['published', 'sold', 'removed'],
            'sold' => ['published'],
        ];

        if (!in_array($target, $allowed[$listing['status']] ?? [], true)) {
            flash('error', 'That status change is not allowed.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $stmt = db()->prepare('UPDATE listings SET status = ? WHERE id = ? AND seller_id = ?');
        $stmt->execute([$target, (int) $listing['id'], (int) $user['id']]);

        $this->history((int) $listing['id'], (string) $listing['status'], $target, 'Changed by seller', (int) $user['id']);
        audit('listing.status_changed', 'listing', (int) $listing['id'], ['from' => $listing['status'], 'to' => $target]);
        notify((int) $user['id'], 'listing', 'Listing marked ' . status_label($target), $listing['title'], '/dashboard/listings');

        flash('success', 'Listing marked as ' . strtolower(status_label($target)) . '.');
        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function uploadImages(string $id): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);

        $files = $_FILES['images'] ?? null;
        if (!is_array($files) || !isset($files['name']) || !is_array($files['name'])) {
            flash('error', 'Select at least one image to upload.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $existing = count(ListingRepository::images((int) $listing['id']));
        $slots = self::MAX_IMAGES - $existing;
        if ($slots <= 0) {
            flash('error', 'A listing can hold up to ' . self::MAX_IMAGES . ' photos.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $stored = 0;
        $problems = [];

        foreach ($files['name'] as $index => $originalName) {
            if ($stored >= $slots) {
                $problems[] = 'Extra photos were skipped (limit ' . self::MAX_IMAGES . ').';
                break;
            }
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $file = [
                'name' => $originalName,
                'type' => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$index] ?? 0,
            ];

            try {
                $path = Uploader::storeImage($file, 'listings/' . $listing['id']);
                $nextOrder = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM vehicle_images WHERE listing_id = ' . (int) $listing['id'])->fetchColumn();
                $stmt = db()->prepare('INSERT INTO vehicle_images (listing_id, file_path, alt, sort_order, is_primary) VALUES (?, ?, ?, ?, 0)');
                $stmt->execute([(int) $listing['id'], $path, $listing['title'], $nextOrder]);
                $stored++;
            } catch (RuntimeException $e) {
                $problems[] = $e->getMessage();
            }
        }

        // First photo becomes the primary image automatically.
        $stmt = db()->prepare('SELECT COUNT(*) FROM vehicle_images WHERE listing_id = ? AND is_primary = 1');
        $stmt->execute([(int) $listing['id']]);
        if ((int) $stmt->fetchColumn() === 0) {
            $stmt = db()->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE listing_id = ? ORDER BY sort_order, id LIMIT 1');
            $stmt->execute([(int) $listing['id']]);
        }

        audit('listing.images_uploaded', 'listing', (int) $listing['id'], ['count' => $stored]);

        if ($stored > 0) {
            flash('success', $stored . ' photo' . ($stored === 1 ? '' : 's') . ' uploaded.');
        }
        foreach (array_unique($problems) as $problem) {
            flash('error', $problem);
        }

        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function primaryImage(string $id, string $image): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);
        $row = $this->ownImage((int) $image, (int) $listing['id']);

        db()->prepare('UPDATE vehicle_images SET is_primary = 0 WHERE listing_id = ?')->execute([(int) $listing['id']]);
        db()->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE id = ?')->execute([(int) $row['id']]);

        flash('success', 'Primary photo updated.');
        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function moveImage(string $id, string $image): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);
        $row = $this->ownImage((int) $image, (int) $listing['id']);
        $direction = (string) input('direction', 'up');

        $images = ListingRepository::images((int) $listing['id']);
        $position = null;
        foreach ($images as $index => $candidate) {
            if ((int) $candidate['id'] === (int) $row['id']) {
                $position = $index;
                break;
            }
        }

        $swapWith = $direction === 'up' ? ($position - 1) : ($position + 1);
        if ($position === null || !isset($images[$swapWith])) {
            flash('info', 'That photo is already at the edge of the order.');
            redirect('/dashboard/listings/' . $listing['id'] . '/edit');
        }

        $ordered = array_map(static fn (array $img): int => (int) $img['id'], $images);
        [$ordered[$position], $ordered[$swapWith]] = [$ordered[$swapWith], $ordered[$position]];

        $stmt = db()->prepare('UPDATE vehicle_images SET sort_order = ? WHERE id = ? AND listing_id = ?');
        foreach ($ordered as $index => $imageId) {
            $stmt->execute([$index + 1, $imageId, (int) $listing['id']]);
        }

        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function deleteImage(string $id, string $image): void
    {
        $user = $this->requireSeller();
        $listing = $this->ownListing($id, (int) $user['id']);
        $row = $this->ownImage((int) $image, (int) $listing['id']);

        $stmt = db()->prepare('DELETE FROM vehicle_images WHERE id = ? AND listing_id = ?');
        $stmt->execute([(int) $row['id'], (int) $listing['id']]);
        Uploader::delete((string) $row['file_path']);

        if ((int) $row['is_primary'] === 1) {
            db()->prepare('UPDATE vehicle_images SET is_primary = 1 WHERE listing_id = ? ORDER BY sort_order, id LIMIT 1')
                ->execute([(int) $listing['id']]);
        }

        flash('success', 'Photo removed.');
        redirect('/dashboard/listings/' . $listing['id'] . '/edit');
    }

    public function inquiries(): void
    {
        $user = $this->requireSeller();

        $stmt = db()->prepare(
            'SELECT i.*, l.title, l.id AS listing_id, l.slug, u.full_name AS buyer_name, u.email AS buyer_email
             FROM inquiries i
             JOIN listings l ON l.id = i.listing_id
             JOIN users u ON u.id = i.sender_id
             WHERE i.seller_id = ?
             ORDER BY i.created_at DESC'
        );
        $stmt->execute([(int) $user['id']]);
        $items = $stmt->fetchAll();

        db()->prepare("UPDATE inquiries SET status = 'read' WHERE seller_id = ? AND status = 'new'")->execute([(int) $user['id']]);

        view('seller/inquiries', [
            'pageTitle' => 'Inquiries — KUHANN',
            'canonical' => absolute_url('/dashboard/inquiries'),
            'items' => $items,
            'seller' => Auth::sellerProfile(),
        ]);
    }

    public function profile(): void
    {
        $this->requireSeller();

        view('seller/profile', [
            'pageTitle' => 'Company profile — KUHANN',
            'canonical' => absolute_url('/dashboard/profile'),
            'seller' => Auth::sellerProfile(),
            'countries' => countries_list(),
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->requireSeller();
        $seller = Auth::sellerProfile();

        $fullName = trim((string) input('full_name'));
        $company = trim((string) input('company_name'));
        $sellerType = (string) input('seller_type', 'dealer');
        $website = trim((string) input('website'));
        $description = trim((string) input('description'));

        if (mb_strlen($fullName) < 2 || mb_strlen($company) < 2) {
            flash('error', 'Enter your name and company name.');
            redirect('/dashboard/profile');
        }
        if (!in_array($sellerType, ['dealer', 'company', 'private'], true)) {
            $sellerType = 'dealer';
        }

        $stmt = db()->prepare('UPDATE users SET full_name = ?, phone = ?, country_id = ?, city = ? WHERE id = ?');
        $stmt->execute([
            $fullName,
            trim((string) input('phone')),
            input_int('country_id') ?: null,
            trim((string) input('city')),
            (int) $user['id'],
        ]);

        $logo = $seller['logo'] ?? null;
        if (!empty($_FILES['logo']['name'])) {
            try {
                $logo = Uploader::storeImage($_FILES['logo'], 'sellers/' . (int) $user['id']);
            } catch (RuntimeException $e) {
                flash('error', 'Logo: ' . $e->getMessage());
            }
        }

        $stmt = db()->prepare('UPDATE sellers SET company_name = ?, seller_type = ?, website = ?, description = ?, logo = ? WHERE user_id = ?');
        $stmt->execute([$company, $sellerType, $website, mb_substr($description, 0, 2000), $logo, (int) $user['id']]);

        audit('seller.profile_updated', 'seller', (int) ($seller['id'] ?? 0));
        flash('success', 'Company profile updated.');
        redirect('/dashboard/profile');
    }

    private function requireSeller(): array
    {
        $user = require_login();

        if ($user['role'] === 'seller') {
            return $user;
        }
        if (in_array($user['role'], ['superadmin', 'admin', 'manager', 'staff'], true)) {
            redirect('/admin');
        }

        flash('info', 'Seller accounts manage vehicle listings. Register as a seller to continue.');
        redirect('/register?type=seller');
    }

    private function ownListing(string $id, int $userId): array
    {
        $stmt = db()->prepare(
            'SELECT l.*, v.category_id, v.brand_id, v.model_id, v.production_year, v.vehicle_condition, v.mileage,
                    v.power_hp, v.power_kw, v.engine_capacity, v.fuel_type, v.gearbox, v.gears, v.euro_class,
                    v.axles, v.axle_configuration, v.cab_type, v.body_type
             FROM listings l JOIN vehicles v ON v.id = l.vehicle_id
             WHERE l.id = ? AND l.seller_id = ? AND l.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([(int) $id, $userId]);
        $listing = $stmt->fetch();

        if (!$listing) {
            abort(404);
        }
        return $listing;
    }

    private function ownImage(int $imageId, int $listingId): array
    {
        $stmt = db()->prepare('SELECT * FROM vehicle_images WHERE id = ? AND listing_id = ? LIMIT 1');
        $stmt->execute([$imageId, $listingId]);
        $image = $stmt->fetch();

        if (!$image) {
            abort(404);
        }
        return $image;
    }

    private function payload(): array
    {
        return [
            'title' => trim((string) input('title')),
            'category_id' => (int) input('category_id', 0),
            'brand_id' => (int) input('brand_id', 0),
            'model_id' => (int) input('model_id', 0) ?: null,
            'production_year' => (int) input('production_year', 0),
            'vehicle_condition' => (string) input('vehicle_condition', 'used'),
            'mileage' => input_int('mileage'),
            'power_hp' => input_int('power_hp'),
            'power_kw' => input_int('power_kw'),
            'engine_capacity' => input_int('engine_capacity'),
            'fuel_type' => (string) input('fuel_type') ?: null,
            'gearbox' => (string) input('gearbox') ?: null,
            'gears' => input_int('gears'),
            'euro_class' => (string) input('euro_class') ?: null,
            'axles' => input_int('axles'),
            'axle_configuration' => (string) input('axle_configuration') ?: null,
            'cab_type' => (string) input('cab_type') ?: null,
            'body_type' => (string) input('body_type') ?: null,
            'price' => input_float('price'),
            'currency' => (string) input('currency', 'EUR'),
            'price_negotiable' => input('price_negotiable') ? 1 : 0,
            'description' => trim((string) input('description')),
            'notes' => trim((string) input('notes')),
            'country_id' => (int) input('country_id', 0),
            'city' => trim((string) input('city')),
            'contact_name' => trim((string) input('contact_name')),
            'contact_phone' => trim((string) input('contact_phone')),
            'contact_email' => trim((string) input('contact_email')),
        ];
    }

    private function payloadFromListing(array $listing): array
    {
        return [
            'title' => (string) $listing['title'],
            'category_id' => (int) $listing['category_id'],
            'brand_id' => (int) $listing['brand_id'],
            'model_id' => $listing['model_id'] !== null ? (int) $listing['model_id'] : null,
            'production_year' => (int) $listing['production_year'],
            'vehicle_condition' => (string) $listing['vehicle_condition'],
            'mileage' => $listing['mileage'] !== null ? (int) $listing['mileage'] : null,
            'power_hp' => $listing['power_hp'] !== null ? (int) $listing['power_hp'] : null,
            'power_kw' => $listing['power_kw'] !== null ? (int) $listing['power_kw'] : null,
            'engine_capacity' => $listing['engine_capacity'] !== null ? (int) $listing['engine_capacity'] : null,
            'fuel_type' => $listing['fuel_type'],
            'gearbox' => $listing['gearbox'],
            'gears' => $listing['gears'] !== null ? (int) $listing['gears'] : null,
            'euro_class' => $listing['euro_class'],
            'axles' => $listing['axles'] !== null ? (int) $listing['axles'] : null,
            'axle_configuration' => $listing['axle_configuration'],
            'cab_type' => $listing['cab_type'],
            'body_type' => $listing['body_type'],
            'price' => $listing['price'] !== null ? (float) $listing['price'] : null,
            'currency' => (string) $listing['currency'],
            'price_negotiable' => (int) $listing['price_negotiable'],
            'description' => (string) ($listing['description'] ?? ''),
            'notes' => (string) ($listing['notes'] ?? ''),
            'country_id' => (int) $listing['country_id'],
            'city' => (string) $listing['city'],
            'contact_name' => (string) $listing['contact_name'],
            'contact_phone' => (string) $listing['contact_phone'],
            'contact_email' => (string) $listing['contact_email'],
        ];
    }

    private function validate(array $data, bool $forSubmit): array
    {
        $errors = [];

        if (mb_strlen($data['title']) < 5) {
            $errors['title'] = 'Give the listing a descriptive title (at least 5 characters).';
        }
        if ($data['category_id'] <= 0) {
            $errors['category_id'] = 'Select a vehicle category.';
        }
        if ($data['brand_id'] <= 0) {
            $errors['brand_id'] = 'Select a brand.';
        }
        if ($data['production_year'] < 1950 || $data['production_year'] > (int) date('Y') + 1) {
            $errors['production_year'] = 'Enter a valid production year.';
        }
        if (!array_key_exists($data['vehicle_condition'], condition_types())) {
            $errors['vehicle_condition'] = 'Select the vehicle condition.';
        }
        if ($data['price'] === null || $data['price'] < 0) {
            $errors['price'] = 'Enter the asking price.';
        }
        if (!array_key_exists($data['currency'], currency_options())) {
            $errors['currency'] = 'Select a valid currency.';
        }
        if ($forSubmit) {
            if (mb_strlen($data['description']) < 30) {
                $errors['description'] = 'Write at least 30 characters describing the vehicle.';
            }
            if ($data['contact_name'] === '') {
                $errors['contact_name'] = 'Enter a contact name.';
            }
            if ($data['contact_phone'] === '') {
                $errors['contact_phone'] = 'Enter a contact phone number.';
            }
            if (!filter_var($data['contact_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['contact_email'] = 'Enter a valid contact email.';
            }
            if ($data['country_id'] <= 0) {
                $errors['country_id'] = 'Select the vehicle location country.';
            }
            if ($data['city'] === '') {
                $errors['city'] = 'Enter the vehicle location city.';
            }
        }

        return $errors;
    }

    private function history(int $listingId, ?string $from, string $to, string $note, int $by): void
    {
        $stmt = db()->prepare('INSERT INTO listing_status_history (listing_id, from_status, to_status, note, changed_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$listingId, $from, $to, mb_substr($note, 0, 255), $by]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = slugify($title);
        $slug = $base;
        $i = 1;
        $stmt = db()->prepare('SELECT 1 FROM listings WHERE slug = ? LIMIT 1');

        while (true) {
            $stmt->execute([$slug]);
            if (!$stmt->fetchColumn()) {
                return $slug;
            }
            $slug = $base . '-' . (++$i);
        }
    }

    private function categoriesFlat(): array
    {
        return db()->query(
            "SELECT id, name, nav_group FROM categories WHERE is_active = 1
             ORDER BY FIELD(nav_group, 'trucks', 'trailers', 'commercial'), sort_order, name"
        )->fetchAll();
    }

    /**
     * @return list<int>
     */
    private function moderators(): array
    {
        $rows = db()->query("SELECT id FROM users WHERE role IN ('superadmin','admin') AND status = 'active'")->fetchAll();
        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }
}
