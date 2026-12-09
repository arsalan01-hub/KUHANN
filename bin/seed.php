<?php

/**
 * Development seed data. Creates reference data (countries, categories, brands,
 * models, permissions, settings) and a small set of clearly marked sample
 * listings. Sample listings are marked with is_sample = 1 and can be removed
 * with `php bin/unseed.php`.
 *
 * Pass `--reference-only` to seed reference data, settings and development
 * accounts without creating any sample listings.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = Database::pdo();

$referenceOnly = in_array('--reference-only', $argv ?? [], true);

if ((int) $pdo->query('SELECT COUNT(*) FROM countries')->fetchColumn() === 0) {
    $countries = [
        ['DE', 'Germany'], ['NL', 'Netherlands'], ['PL', 'Poland'], ['SE', 'Sweden'],
        ['NO', 'Norway'], ['DK', 'Denmark'], ['BE', 'Belgium'], ['FR', 'France'],
        ['ES', 'Spain'], ['IT', 'Italy'], ['AT', 'Austria'], ['CZ', 'Czechia'],
        ['LT', 'Lithuania'], ['LV', 'Latvia'], ['EE', 'Estonia'], ['FI', 'Finland'],
        ['GB', 'United Kingdom'], ['CH', 'Switzerland'], ['RO', 'Romania'], ['HU', 'Hungary'],
        ['SK', 'Slovakia'], ['SI', 'Slovenia'], ['HR', 'Croatia'], ['BG', 'Bulgaria'],
        ['TR', 'Turkey'], ['UA', 'Ukraine'], ['PT', 'Portugal'], ['IE', 'Ireland'],
        ['LU', 'Luxembourg'], ['RS', 'Serbia'],
    ];

    $stmt = $pdo->prepare('INSERT INTO countries (code, name, sort_order, is_active) VALUES (?, ?, ?, 1)');
    foreach ($countries as $index => [$code, $name]) {
        $stmt->execute([$code, $name, $index + 1]);
    }
    echo 'Seeded ' . count($countries) . " countries\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
    $categories = [
        ['Truck Tractors', 'trucks'], ['Heavy Trucks', 'trucks'], ['Dump Trucks', 'trucks'],
        ['Flatbed Trucks', 'trucks'], ['Box Trucks', 'trucks'], ['Refrigerated Trucks', 'trucks'],
        ['Curtain Sider Trucks', 'trucks'], ['Crane Trucks', 'trucks'], ['Tanker Trucks', 'trucks'],
        ['Concrete Mixer Trucks', 'trucks'], ['Garbage Trucks', 'trucks'], ['Vans', 'commercial'],
        ['Trailers', 'trailers'], ['Semi-Trailers', 'trailers'], ['Low Loaders', 'trailers'],
        ['Agricultural Vehicles', 'commercial'], ['Construction Machinery', 'commercial'],
        ['Other Commercial Vehicles', 'commercial'],
    ];

    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, nav_group, sort_order, is_active) VALUES (?, ?, ?, ?, 1)');
    foreach ($categories as $index => [$name, $group]) {
        $stmt->execute([$name, slugify($name), $group, $index + 1]);
    }
    echo 'Seeded ' . count($categories) . " categories\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM brands')->fetchColumn() === 0) {
    $brands = [
        'Mercedes-Benz' => ['Actros', 'Axor', 'Atego', 'Arocs', 'Antos'],
        'MAN' => ['TGX', 'TGS', 'TGM', 'TGL'],
        'Volvo' => ['FH', 'FH16', 'FM', 'FMX', 'FE', 'FL'],
        'DAF' => ['XF', 'XG', 'CF', 'LF'],
        'Scania' => ['R Series', 'S Series', 'G Series', 'P Series'],
        'Renault Trucks' => ['T', 'T High', 'C', 'K', 'D'],
        'Iveco' => ['S-Way', 'X-Way', 'Stralis', 'Eurocargo', 'Daily'],
        'Ford Trucks' => ['F-MAX', 'F-LINE', '1848T'],
        'Freightliner' => ['Cascadia', 'Coronado', 'M2 106'],
        'Kenworth' => ['T680', 'T880', 'W900'],
        'Peterbilt' => ['579', '567', '389'],
        'Other' => [],
    ];

    $brandStmt = $pdo->prepare('INSERT INTO brands (name, slug, sort_order, is_active) VALUES (?, ?, ?, 1)');
    $modelStmt = $pdo->prepare('INSERT INTO models (brand_id, name, is_active) VALUES (?, ?, 1)');
    $order = 0;
    foreach ($brands as $name => $models) {
        $order++;
        $brandStmt->execute([$name, slugify($name), $order]);
        $brandId = (int) $pdo->lastInsertId();
        foreach ($models as $model) {
            $modelStmt->execute([$brandId, $model]);
        }
    }
    echo 'Seeded ' . count($brands) . " brands and models\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM permissions')->fetchColumn() === 0) {
    $permissions = [
        ['dashboard.view', 'View administration dashboard', 'Overview'],
        ['listings.view', 'View all listings', 'Listings'],
        ['listings.approve', 'Approve or reject listings', 'Listings'],
        ['listings.edit', 'Edit and suspend listings', 'Listings'],
        ['listings.feature', 'Feature listings', 'Listings'],
        ['listings.delete', 'Remove listings', 'Listings'],
        ['sellers.verify', 'Verify seller accounts', 'Sellers'],
        ['users.manage', 'Manage user accounts', 'Users'],
        ['reports.manage', 'Handle reports', 'Moderation'],
        ['messages.moderate', 'Moderate messages', 'Moderation'],
        ['categories.manage', 'Manage categories', 'Catalogue'],
        ['brands.manage', 'Manage brands', 'Catalogue'],
        ['models.manage', 'Manage models', 'Catalogue'],
        ['countries.manage', 'Manage countries', 'Catalogue'],
        ['content.manage', 'Manage website content', 'Content'],
        ['settings.manage', 'Manage settings', 'Settings'],
        ['permissions.manage', 'Assign role permissions', 'Settings'],
        ['audit.view', 'View audit logs', 'Settings'],
    ];

    $permStmt = $pdo->prepare('INSERT INTO permissions (slug, name, group_name) VALUES (?, ?, ?)');
    $ids = [];
    foreach ($permissions as [$slug, $name, $group]) {
        $permStmt->execute([$slug, $name, $group]);
        $ids[$slug] = (int) $pdo->lastInsertId();
    }

    $roles = [
        'admin' => ['dashboard.view', 'listings.view', 'listings.approve', 'listings.edit', 'listings.feature',
            'sellers.verify', 'users.manage', 'reports.manage', 'messages.moderate', 'categories.manage',
            'brands.manage', 'models.manage', 'countries.manage', 'content.manage', 'audit.view'],
        'manager' => ['dashboard.view', 'listings.view', 'listings.edit', 'sellers.verify', 'reports.manage'],
        'staff' => ['dashboard.view', 'listings.view', 'messages.moderate'],
    ];

    $rpStmt = $pdo->prepare('INSERT INTO role_permissions (role, permission_id) VALUES (?, ?)');
    foreach ($roles as $role => $slugs) {
        foreach ($slugs as $slug) {
            $rpStmt->execute([$role, $ids[$slug]]);
        }
    }
    echo "Seeded permissions and role matrix\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM website_settings')->fetchColumn() === 0) {
    $settings = [
        'site.name' => 'KUHANN',
        'site.tagline' => 'International heavy vehicle marketplace',
        'contact.email' => 'hello@kuhann.example',
        'contact.phone' => '+49 40 0000 000',
        'contact.address' => 'Hamburg, Germany',
        'footer.about' => 'KUHANN is an independent marketplace where verified dealers, companies and private sellers publish heavy vehicles, trucks and trailers for professional buyers. Every listing is created inside KUHANN.',
        'seo.home_title' => 'KUHANN — International Heavy Vehicle Marketplace',
        'seo.home_description' => 'Buy and sell trucks, trailers and commercial vehicles worldwide on KUHANN, the independent heavy vehicle marketplace.',
        'page.about_title' => 'About KUHANN',
        'page.about_body' => "KUHANN is an independent online marketplace dedicated to buying, selling, discovering and comparing heavy trucks, commercial vehicles and trailers.\n\nThe marketplace connects professional sellers with buyers across Europe and beyond. Every advertisement on KUHANN is created directly by a registered seller inside the platform — we do not scrape or copy listings from other websites.\n\nSeller accounts are reviewed by our team before the verified badge is displayed, and every published listing passes moderation before it appears in search results.",
        'page.contact_body' => 'Questions about an account, a listing or a partnership? Send a message and the KUHANN team will reply.',
        'page.privacy_title' => 'Privacy Policy',
        'page.privacy_body' => "KUHANN processes personal data to operate the marketplace: account details, listing information, inquiries and messages.\n\nData is stored in the marketplace database and is only shared between the participants of a conversation, or with authorised moderators for safety and abuse handling.\n\nYou can request access to, correction of, or deletion of your personal data by contacting the marketplace team. This policy text is a development placeholder and must be reviewed before production use.",
        'page.terms_title' => 'Terms and Conditions',
        'page.terms_body' => "KUHANN is a marketplace that connects sellers and buyers of commercial vehicles. KUHANN is not a party to any sale and does not guarantee the condition, legality or availability of any vehicle.\n\nSellers are responsible for the accuracy of their listings and for the lawful sale of their vehicles. Buyers must verify vehicles, documents and payment arrangements directly with the seller.\n\nListings that break marketplace rules may be rejected, suspended or removed. These terms are a development placeholder and must be reviewed before production use.",
    ];

    $stmt = $pdo->prepare('INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    $sections = [
        ['why', 'Why KUHANN', 'A marketplace built for commercial vehicle professionals',
            'Every listing is created inside KUHANN by a registered seller, and every advertisement passes moderation before it goes live. Technical specifications are structured, so you can filter by axle configuration, emission class, gearbox and more instead of reading through free text.'],
        ['how', 'How it works', 'Three steps from search to conversation',
            'Search the catalogue with trade-specific filters. Save vehicles and searches to your account. Contact the seller directly through an inquiry or an internal message — KUHANN keeps the conversation in one place.'],
    ];
    $stmt = $pdo->prepare('INSERT INTO homepage_sections (section_key, title, subtitle, body, is_active, sort_order) VALUES (?, ?, ?, ?, 1, ?)');
    foreach ($sections as $index => [$key, $title, $subtitle, $body]) {
        $stmt->execute([$key, $title, $subtitle, $body, $index + 1]);
    }
    echo "Seeded website settings and homepage sections\n";
}

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    $countryIds = [];
    foreach ($pdo->query('SELECT id, code FROM countries')->fetchAll() as $row) {
        $countryIds[$row['code']] = (int) $row['id'];
    }

    $accounts = [
        ['admin@kuhann.com', 'Kuhhan!Admin2026', 'KUHANN SuperAdmin', 'superadmin', 'DE', 'Hamburg', '+49 40 0000 001'],
        ['seller@kuhann.com', 'Kuhhan!Seller2026', 'Lars Nyberg', 'seller', 'SE', 'Göteborg', '+46 31 000 000'],
        ['dealer@kuhann.com', 'Kuhhan!Dealer2026', 'Anna Weber', 'seller', 'DE', 'Duisburg', '+49 203 000 000'],
        ['partner@kuhann.com', 'Kuhhan!Partner2026', 'Marek Nowak', 'seller', 'PL', 'Poznań', '+48 61 000 000'],
        ['buyer@kuhann.com', 'Kuhhan!Buyer2026', 'Tomasz Kowalski', 'buyer', 'PL', 'Warszawa', '+48 22 000 000'],
    ];

    $userStmt = $pdo->prepare(
        'INSERT INTO users (email, password_hash, full_name, phone, role, status, country_id, city) VALUES (?, ?, ?, ?, ?, \'active\', ?, ?)'
    );
    $ids = [];
    foreach ($accounts as [$email, $password, $name, $role, $country, $city, $phone]) {
        $userStmt->execute([
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $name,
            $phone,
            $role,
            $countryIds[$country] ?? null,
            $city,
        ]);
        $ids[$email] = (int) $pdo->lastInsertId();
    }

    $sellerStmt = $pdo->prepare(
        'INSERT INTO sellers (user_id, company_name, seller_type, website, description, verification_status, verified_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $sellerStmt->execute([
        $ids['seller@kuhann.com'],
        'Nordic Haulage AB',
        'dealer',
        'https://nordichaulage.example',
        'Scandinavian dealer of long-haul tractor units and curtainsider trailers. Export documents and EU transport can be arranged.',
        'approved',
        date('Y-m-d H:i:s', time() - 86400 * 40),
    ]);
    $sellerStmt->execute([
        $ids['dealer@kuhann.com'],
        'Rhein Nutzfahrzeuge GmbH',
        'dealer',
        'https://rhein-nfz.example',
        'Commercial vehicle dealer in the Rhine-Ruhr region. Tipper, mixer and construction trucks with workshop history.',
        'approved',
        date('Y-m-d H:i:s', time() - 86400 * 22),
    ]);
    $sellerStmt->execute([
        $ids['partner@kuhann.com'],
        'Baltic Truck Trade',
        'company',
        null,
        'Trading company focused on used tractor units for the Baltic and Eastern European market.',
        'pending',
        null,
    ]);

    $pdo->prepare('INSERT INTO buyer_profiles (user_id, bio) VALUES (?, ?)')->execute([
        $ids['buyer@kuhann.com'],
        'Looking for Euro 6 tractor units and a curtainsider trailer.',
    ]);

    foreach (['seller@kuhann.com', 'dealer@kuhann.com', 'partner@kuhann.com', 'buyer@kuhann.com'] as $email) {
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$ids[$email], 'account', 'Welcome to KUHANN', 'Your development sample account is ready.', '/account']);
    }

    echo "Seeded development accounts\n";
}

if (!$referenceOnly && (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn() === 0) {
    $countryIds = [];
    foreach ($pdo->query('SELECT id, code FROM countries')->fetchAll() as $row) {
        $countryIds[$row['code']] = (int) $row['id'];
    }
    $categoryIds = [];
    foreach ($pdo->query('SELECT id, name FROM categories')->fetchAll() as $row) {
        $categoryIds[$row['name']] = (int) $row['id'];
    }
    $brandIds = [];
    foreach ($pdo->query('SELECT id, name FROM brands')->fetchAll() as $row) {
        $brandIds[$row['name']] = (int) $row['id'];
    }
    $modelIds = [];
    foreach ($pdo->query('SELECT id, brand_id, name FROM models')->fetchAll() as $row) {
        $modelIds[$row['brand_id'] . '|' . $row['name']] = (int) $row['id'];
    }
    $userIds = [];
    foreach ($pdo->query('SELECT id, email FROM users')->fetchAll() as $row) {
        $userIds[$row['email']] = (int) $row['id'];
    }

    $samples = [
        ['2019 Volvo FH 500 6x2 Globetrotter', 'Truck Tractors', 'Volvo', 'FH', 2019, 612000, 500, 368, 12777, 'diesel', 'automatic', 12, 'Euro 6', 3, '6x2', 'Sleeper Cab', 'Tractor unit', 54500, 'EUR', 'DE', 'Hamburg', 'seller@kuhann.com', 1, 'published', 4,
            'Well maintained long-haul tractor unit with full service history, retarder, fridge and two bunks. Tyres approximately 70 percent. Export documents available.'],
        ['2017 MAN TGX 18.500 4x2 BLS', 'Truck Tractors', 'MAN', 'TGX', 2017, 784000, 500, 368, 12419, 'diesel', 'automatic', 12, 'Euro 6', 2, '4x2', 'XXL Cab', 'Tractor unit', 38900, 'EUR', 'NL', 'Rotterdam', 'dealer@kuhann.com', 1, 'published', 9,
            'Fleet-maintained TGX with XXL cab, refrigerator, parking heater and new brake discs. Suitable for international transport.'],
        ['2021 Scania R 450 6x2 twin steer', 'Truck Tractors', 'Scania', 'R Series', 2021, 398000, 450, 331, 12742, 'diesel', 'semi-automatic', 12, 'Euro 6', 3, '6x2', 'High Roof', 'Tractor unit', 79900, 'EUR', 'SE', 'Göteborg', 'seller@kuhann.com', 1, 'published', 2,
            'Low mileage R 450 with Opticruise, retarder, leather interior and full Scania service history. Ready for the road.'],
        ['2016 DAF XF 460 FT 4x2 Space Cab', 'Truck Tractors', 'DAF', 'XF', 2016, 921000, 460, 340, 12902, 'diesel', 'automatic', 12, 'Euro 6', 2, '4x2', 'Sleeper Cab', 'Tractor unit', 27500, 'EUR', 'PL', 'Poznań', 'partner@kuhann.com', 0, 'published', 16,
            'High mileage but well serviced XF 460. New turbo at 880 000 km, recent clutch. Ideal entry-level international tractor.'],
        ['2015 MAN TGS 33.400 6x4 tipper', 'Dump Trucks', 'MAN', 'TGS', 2015, 486000, 400, 294, 10518, 'diesel', 'manual', 16, 'Euro 5', 3, '6x4', 'Day Cab', 'Tipper', 34900, 'EUR', 'DE', 'Duisburg', 'dealer@kuhann.com', 0, 'published', 21,
            'Steel tipper body with tarpaulin, hydraulic front-end tipping gear. Workshop checked, ready for construction season.'],
        ['2014 Mercedes-Benz Arocs 3240 8x4 mixer', 'Concrete Mixer Trucks', 'Mercedes-Benz', 'Arocs', 2014, 298000, 400, 294, 10677, 'diesel', 'automatic', 12, 'Euro 6', 4, '8x4', 'Day Cab', 'Concrete mixer', 41500, 'EUR', 'DE', 'Duisburg', 'dealer@kuhann.com', 0, 'published', 12,
            '8 m³ Stetter mixer drum, recent hydraulic service, new water pump. Truck is in daily use and available immediately.'],
        ['2020 Volvo FM 330 4x2 refrigerated box', 'Refrigerated Trucks', 'Volvo', 'FM', 2020, 274000, 330, 243, 7698, 'diesel', 'automatic', 12, 'Euro 6', 2, '4x2', 'Sleeper Cab', 'Refrigerated box', 62900, 'EUR', 'NL', 'Rotterdam', 'dealer@kuhann.com', 1, 'published', 6,
            'Carrier Supra 1150 MT unit, dual evaporator, ATP-ready box with side door and aluminium floor. Tail lift available.'],
        ['2019 Renault Trucks D 16 box body', 'Box Trucks', 'Renault Trucks', 'D', 2019, 318000, 280, 206, 7698, 'diesel', 'automatic', 6, 'Euro 6', 2, '4x2', 'Day Cab', 'Box body', 36900, 'EUR', 'FR', 'Lyon', 'seller@kuhann.com', 0, 'published', 11,
            '7.5 t box truck with 1 000 kg tail lift, load securing rails and interior lighting. One owner, full service history.'],
        ['2013 Scania P 360 6x2 crane truck', 'Crane Trucks', 'Scania', 'P Series', 2013, 512000, 360, 265, 11705, 'diesel', 'manual', 12, 'Euro 5', 3, '6x2', 'Day Cab', 'Crane truck', 44900, 'EUR', 'SE', 'Göteborg', 'seller@kuhann.com', 0, 'published', 26,
            'Palfinger PK 18002 crane with remote control, flatbed with side gates and stabilisers. Crane inspected last year.'],
        ['2016 Iveco Stralis 6x2 fuel tanker', 'Tanker Trucks', 'Iveco', 'Stralis', 2016, 640000, 460, 338, 11112, 'diesel', 'automatic', 12, 'Euro 6', 3, '6x2', 'Day Cab', 'Tanker', 57500, 'EUR', 'IT', 'Milan', 'dealer@kuhann.com', 0, 'published', 33,
            'Aluminium tank, 4 compartments, bottom loading, ADR equipment complete. Tank inspected and certified.'],
        ['2018 Schmitz Cargobull SCS 24/L curtainsider', 'Semi-Trailers', 'Other', null, 2018, null, null, null, null, null, null, null, null, 3, '6x2', null, 'Curtainsider', 21900, 'EUR', 'DE', 'Hamburg', 'seller@kuhann.com', 0, 'published', 7,
            'Three-axle curtainsider semi-trailer with sliding roof, aluminium side boards, new tarpaulin 2024 and certified brakes.'],
        ['2017 Kögel low loader trailer', 'Low Loaders', 'Other', null, 2017, null, null, null, null, null, null, null, null, 4, '8x2', null, 'Low loader', 33500, 'EUR', 'PL', 'Poznań', 'partner@kuhann.com', 0, 'published', 19,
            'Extendable low loader for machinery transport, hydraulic ramps, outriggers and lashing points. Ready for heavy haulage.'],
        ['2020 Ford Trucks F-MAX 500 4x2', 'Truck Tractors', 'Ford Trucks', 'F-MAX', 2020, 289000, 500, 368, 12740, 'diesel', 'automatic', 12, 'Euro 6', 2, '4x2', 'Sleeper Cab', 'Tractor unit', 58900, 'EUR', 'TR', 'Istanbul', 'partner@kuhann.com', 0, 'pending', 1,
            'F-MAX with fridge, inverter and air conditioning. One owner, service contract with Ford Trucks until 2026.'],
        ['2018 DAF CF 410 6x2 curtainsider', 'Curtain Sider Trucks', 'DAF', 'CF', 2018, 467000, 410, 302, 10837, 'diesel', 'automatic', 12, 'Euro 6', 3, '6x2', 'Day Cab', 'Curtainsider', 32900, 'EUR', 'BE', 'Antwerp', 'dealer@kuhann.com', 0, 'draft', 0,
            'Curtainsider body with side loading, tail lift and load securing equipment. Draft listing, photos being prepared.'],
        ['2016 Volvo FH 460 4x2 Globetrotter', 'Truck Tractors', 'Volvo', 'FH', 2016, 1045000, 460, 338, 12777, 'diesel', 'automatic', 12, 'Euro 6', 2, '4x2', 'Sleeper Cab', 'Tractor unit', 21900, 'EUR', 'SE', 'Malmö', 'seller@kuhann.com', 0, 'sold', 60,
            'Sold. High mileage tractor used on regional distribution, sold with fresh service.'],
    ];

    $vehicleStmt = $pdo->prepare(
        'INSERT INTO vehicles (category_id, brand_id, model_id, production_year, vehicle_condition, mileage, power_hp, power_kw,
            engine_capacity, fuel_type, gearbox, gears, euro_class, axles, axle_configuration, cab_type, body_type)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $listingStmt = $pdo->prepare(
        'INSERT INTO listings (seller_id, vehicle_id, title, slug, price, currency, price_negotiable, description, contact_name,
            contact_phone, contact_email, country_id, city, status, is_featured, is_sample, views, published_at, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?)'
    );
    $imageStmt = $pdo->prepare('INSERT INTO vehicle_images (listing_id, file_path, alt, sort_order, is_primary) VALUES (?, ?, ?, ?, ?)');
    $historyStmt = $pdo->prepare('INSERT INTO listing_status_history (listing_id, from_status, to_status, note, changed_by) VALUES (?, ?, ?, ?, ?)');

    $created = 0;
    foreach ($samples as $sample) {
        [$title, $category, $brand, $model, $year, $mileage, $hp, $kw, $cc, $fuel, $gearbox, $gears, $euro,
            $axles, $axleConfig, $cab, $body, $price, $currency, $country, $city, $sellerEmail, $featured, $status, $daysAgo, $description] = $sample;

        $brandId = $brandIds[$brand] ?? $brandIds['Other'];
        $modelId = $model !== null ? ($modelIds[$brandId . '|' . $model] ?? null) : null;
        $sellerId = $userIds[$sellerEmail] ?? $userIds['seller@kuhann.com'];

        $vehicleStmt->execute([
            $categoryIds[$category] ?? $categoryIds['Truck Tractors'],
            $brandId,
            $modelId,
            $year,
            'used',
            $mileage,
            $hp,
            $kw,
            $cc,
            $fuel,
            $gearbox,
            $gears,
            $euro,
            $axles,
            $axleConfig,
            $cab,
            $body,
        ]);
        $vehicleId = (int) $pdo->lastInsertId();

        $publishedAt = $daysAgo > 0 ? date('Y-m-d H:i:s', time() - $daysAgo * 86400) : null;
        $listingStmt->execute([
            $sellerId,
            $vehicleId,
            '[Sample] ' . $title,
            slugify($title) . '-' . $vehicleId,
            $price,
            $currency,
            $description,
            'KUHANN sample data',
            '+00 000 000 000',
            'samples@kuhann.example',
            $countryIds[$country] ?? null,
            $city,
            $status,
            $featured,
            random_int(20, 900),
            $publishedAt,
            $publishedAt ?? date('Y-m-d H:i:s'),
        ]);
        $listingId = (int) $pdo->lastInsertId();

        $images = [$created % 6 + 1, ($created + 2) % 6 + 1];
        foreach (array_unique($images) as $index => $imageNumber) {
            $imageStmt->execute([
                $listingId,
                '/assets/img/samples/vehicle-' . $imageNumber . '.svg',
                '[Sample] ' . $title,
                $index,
                $index === 0 ? 1 : 0,
            ]);
        }

        $historyStmt->execute([$listingId, null, 'draft', 'Sample listing created', $sellerId]);
        if ($status !== 'draft') {
            $historyStmt->execute([$listingId, 'draft', 'pending', 'Submitted for review', $sellerId]);
        }
        if ($status === 'published' || $status === 'sold') {
            $historyStmt->execute([$listingId, 'pending', $status, 'Approved by moderation', $userIds['admin@kuhann.com']]);
        }

        $created++;
    }

    // A saved favourite and a saved search for the demo buyer account.
    $buyerId = $userIds['buyer@kuhann.com'] ?? null;
    if ($buyerId) {
        $firstListing = (int) $pdo->query("SELECT id FROM listings WHERE status = 'published' ORDER BY id LIMIT 1")->fetchColumn();
        if ($firstListing) {
            $pdo->prepare('INSERT IGNORE INTO favorites (user_id, listing_id) VALUES (?, ?)')->execute([$buyerId, $firstListing]);
        }
        $pdo->prepare('INSERT INTO saved_searches (user_id, name, params_json) VALUES (?, ?, ?)')->execute([
            $buyerId,
            'Euro 6 tractor units',
            json_encode(['category' => 'truck-tractors', 'euro' => 'Euro 6', 'sort' => 'newest']),
        ]);
    }

    echo 'Seeded ' . $created . " sample listings (marked as sample data)\n";
}
