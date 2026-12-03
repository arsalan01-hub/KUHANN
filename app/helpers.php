<?php

declare(strict_types=1);

/* ---------------------------------------------------------------------------
 | Configuration & environment
 * ------------------------------------------------------------------------ */

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['__config'] ?? [];
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function db(): PDO
{
    return Database::pdo();
}

/* ---------------------------------------------------------------------------
 | Escaping & urls
 * ------------------------------------------------------------------------ */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    if ($path === '' || $path === '/') {
        return '/';
    }
    return '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = PUBLIC_PATH . '/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : false;

    return '/assets/' . $path . ($version ? '?v=' . $version : '');
}

function absolute_url(string $path = '/'): string
{
    $base = (string) config('app.url');
    if ($base !== '') {
        return $base . url($path);
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path);
}

function redirect(string $to, int $status = 302): never
{
    header('Location: ' . url($to), true, $status);
    exit;
}

function back(string $fallback = '/'): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($referer !== '' && $host !== '' && str_contains($referer, $host)) {
        header('Location: ' . $referer);
        exit;
    }
    redirect($fallback);
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);

    if ($code === 404) {
        view('errors/404', ['pageTitle' => 'Page not found']);
        exit;
    }

    view('errors/generic', [
        'pageTitle' => 'Request not completed',
        'code' => $code,
        'message' => $message !== '' ? $message : 'The request could not be completed.',
    ]);
    exit;
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = '/' . trim($path, '/');
    return $path === '/' ? '/' : rtrim($path, '/');
}

function query_with(array $overrides): string
{
    $query = $_GET;
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    $string = http_build_query($query);
    return $string === '' ? '' : '?' . $query_string = $string;
}

/* ---------------------------------------------------------------------------
 | Flash messages, old input, validation errors
 * ------------------------------------------------------------------------ */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

function remember_old(array $input): void
{
    unset($input['_token'], $input['password'], $input['password_confirmation']);
    $_SESSION['_old'] = $input;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function remember_errors(array $errors): void
{
    $_SESSION['_errors'] = $errors;
}

function errors(): array
{
    return $_SESSION['_errors'] ?? [];
}

function error_for(string $field): string
{
    return (string) (errors()[$field] ?? '');
}

function clear_form_state(): void
{
    unset($_SESSION['_old'], $_SESSION['_errors']);
}

/* ---------------------------------------------------------------------------
 | CSRF
 * ------------------------------------------------------------------------ */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        view('errors/generic', [
            'pageTitle' => 'Session expired',
            'code' => 419,
            'message' => 'Your session expired. Please go back, refresh the page and try again.',
        ]);
        exit;
    }
}

/* ---------------------------------------------------------------------------
 | Views
 * ------------------------------------------------------------------------ */

function partial(string $template, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/views/partials/' . $template . '.php';
}

function view(string $template, array $data = [], ?string $layout = 'layouts/app'): void
{
    if ($layout === 'layouts/app' && str_starts_with($template, 'admin/')) {
        $layout = 'layouts/admin';
    }
    $data['currentUser'] = $data['currentUser'] ?? current_user();
    extract($data, EXTR_SKIP);

    ob_start();
    require APP_PATH . '/views/' . $template . '.php';
    $content = ob_get_clean();

    if ($layout === null) {
        echo $content;
        return;
    }

    require APP_PATH . '/views/' . $layout . '.php';
}


/* ---------------------------------------------------------------------------
 | Formatting
 * ------------------------------------------------------------------------ */

function money(?float $amount, string $currency = 'EUR'): string
{
    if ($amount === null) {
        return 'Price on request';
    }

    $symbols = ['EUR' => '€', 'USD' => '$', 'GBP' => '£'];
    $formatted = number_format($amount, 0, '.', ' ');

    return isset($symbols[$currency])
        ? $symbols[$currency] . ' ' . $formatted
        : $formatted . ' ' . $currency;
}

function num(mixed $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    return number_format((float) $value, 0, '.', ' ');
}

function status_label(string $status): string
{
    return [
        'draft' => 'Draft',
        'pending' => 'Pending review',
        'published' => 'Published',
        'rejected' => 'Rejected',
        'reserved' => 'Reserved',
        'sold' => 'Sold',
        'expired' => 'Expired',
        'suspended' => 'Suspended',
        'removed' => 'Removed',
        'approved' => 'Approved',
        'active' => 'Active',
        'open' => 'Open',
        'reviewing' => 'Reviewing',
        'resolved' => 'Resolved',
        'dismissed' => 'Dismissed',
        'new' => 'New',
        'read' => 'Read',
        'replied' => 'Replied',
        'closed' => 'Closed',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function status_badge(string $status): string
{
    $map = [
        'published' => 'badge--green',
        'approved' => 'badge--green',
        'active' => 'badge--green',
        'pending' => 'badge--amber',
        'draft' => 'badge--grey',
        'rejected' => 'badge--red',
        'suspended' => 'badge--red',
        'removed' => 'badge--red',
        'sold' => 'badge--navy',
        'reserved' => 'badge--blue',
        'expired' => 'badge--grey',
        'open' => 'badge--amber',
        'reviewing' => 'badge--blue',
        'resolved' => 'badge--green',
        'dismissed' => 'badge--grey',
    ];
    return $map[$status] ?? 'badge--grey';
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '—';
    }
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return (int) floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return (int) floor($diff / 3600) . ' h ago';
    }
    if ($diff < 604800) {
        return (int) floor($diff / 86400) . ' d ago';
    }
    return date('d M Y', $ts);
}

function date_short(?string $datetime): string
{
    return $datetime ? date('d M Y', strtotime($datetime)) : '—';
}

/* ---------------------------------------------------------------------------
 | Settings & shared data
 * ------------------------------------------------------------------------ */

function settings_all(): array
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM website_settings') as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable) {
        $settings = [];
    }
    return $settings;
}

function setting(string $key, ?string $default = null): ?string
{
    $settings = settings_all();
    return $settings[$key] ?? $default;
}

function nav_categories(): array
{
    static $groups = null;
    if ($groups !== null) {
        return $groups;
    }
    $groups = ['trucks' => [], 'trailers' => [], 'commercial' => []];
    try {
        $rows = db()->query('SELECT id, name, slug, nav_group, image FROM categories WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
        foreach ($rows as $row) {
            $groups[$row['nav_group']][] = $row;
        }
    } catch (Throwable) {
        // database not ready yet
    }
    return $groups;
}

function countries_list(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = db()->query('SELECT id, code, name FROM countries WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
    }
    return $rows;
}

function brands_list(): array
{
    static $rows = null;
    if ($rows === null) {
        $rows = db()->query('SELECT id, name, slug FROM brands WHERE is_active = 1 ORDER BY sort_order, name')->fetchAll();
    }
    return $rows;
}

function currency_options(): array
{
    return [
        'EUR' => 'EUR — Euro',
        'USD' => 'USD — US Dollar',
        'GBP' => 'GBP — Pound Sterling',
        'PLN' => 'PLN — Polish Zloty',
        'SEK' => 'SEK — Swedish Krona',
        'NOK' => 'NOK — Norwegian Krone',
        'DKK' => 'DKK — Danish Krone',
        'CHF' => 'CHF — Swiss Franc',
    ];
}

function axle_configurations(): array
{
    return ['4x2', '4x4', '6x2', '6x4', '6x6', '8x2', '8x4', '8x6', '8x8'];
}

function euro_classes(): array
{
    return ['Euro 1', 'Euro 2', 'Euro 3', 'Euro 4', 'Euro 5', 'Euro 6', 'Euro 6e'];
}

function cab_types(): array
{
    return ['Day Cab', 'Sleeper Cab', 'High Roof', 'XXL Cab', 'Other'];
}

function fuel_types(): array
{
    return ['diesel' => 'Diesel', 'electric' => 'Electric', 'hybrid' => 'Hybrid', 'other' => 'Other'];
}

function gearbox_types(): array
{
    return ['automatic' => 'Automatic', 'manual' => 'Manual', 'semi-automatic' => 'Semi-Automatic'];
}

function condition_types(): array
{
    return ['used' => 'Used', 'new' => 'New', 'refurbished' => 'Refurbished'];
}

/* ---------------------------------------------------------------------------
 | Auth helpers
 * ------------------------------------------------------------------------ */

function current_user(): ?array
{
    return Auth::user();
}

function can(string $permission): bool
{
    return Auth::can($permission);
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $_SESSION['_intended'] = request_path();
        flash('info', 'Please log in to continue.');
        redirect('/login');
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        abort(403, 'You do not have access to this area.');
    }
    return $user;
}

function require_permission(string $permission): array
{
    $user = require_login();
    if (!Auth::can($permission)) {
        abort(403, 'You do not have access to this area.');
    }
    return $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], ['superadmin', 'admin', 'manager', 'staff'], true);
}

function unread_counts(): array
{
    static $counts = null;
    if ($counts !== null) {
        return $counts;
    }
    $counts = ['messages' => 0, 'notifications' => 0, 'favorites' => 0];
    $user = current_user();
    if (!$user) {
        return $counts;
    }
    $stmt = db()->prepare(
        'SELECT COUNT(*) FROM messages m
         JOIN conversations c ON c.id = m.conversation_id
         WHERE m.is_read = 0 AND m.deleted_at IS NULL AND m.sender_id <> ?
           AND (c.buyer_id = ? OR c.seller_id = ?)'
    );
    $stmt->execute([$user['id'], $user['id'], $user['id']]);
    $counts['messages'] = (int) $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$user['id']]);
    $counts['notifications'] = (int) $stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM favorites WHERE user_id = ?');
    $stmt->execute([$user['id']]);
    $counts['favorites'] = (int) $stmt->fetchColumn();

    return $counts;
}

function is_favorite(int $listingId): bool
{
    static $cache = [];
    $user = current_user();
    if (!$user) {
        return false;
    }
    if (!array_key_exists($listingId, $cache)) {
        $stmt = db()->prepare('SELECT 1 FROM favorites WHERE user_id = ? AND listing_id = ? LIMIT 1');
        $stmt->execute([$user['id'], $listingId]);
        $cache[$listingId] = (bool) $stmt->fetchColumn();
    }
    return $cache[$listingId];
}

/* ---------------------------------------------------------------------------
 | Compare list (session based, max 4)
 * ------------------------------------------------------------------------ */

function compare_ids(): array
{
    return array_values(array_map('intval', $_SESSION['compare'] ?? []));
}

function compare_count(): int
{
    return count($_SESSION['compare'] ?? []);
}

/* ---------------------------------------------------------------------------
 | Audit log & notifications
 * ------------------------------------------------------------------------ */

function audit(string $action, ?string $entityType = null, ?int $entityId = null, array $meta = []): void
{
    try {
        $stmt = db()->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip, meta) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            current_user()['id'] ?? null,
            $action,
            $entityType,
            $entityId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    } catch (Throwable) {
        // audit logging must never break a request
    }
}

/**
 * Sends a plain-text email through the configured SMTP relay. Delivery
 * problems are logged and never break the request.
 */
function mail_send(string $to, string $subject, string $body): bool
{
    return Mailer::fromConfig()->send($to, $subject, $body);
}


function notify(int $userId, string $type, string $title, string $body = '', string $link = ''): void
{
    try {
        $stmt = db()->prepare('INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $type, $title, $body, $link]);
    } catch (Throwable) {
        // notifications are best effort
    }
}

/* ---------------------------------------------------------------------------
 | Misc helpers
 * ------------------------------------------------------------------------ */


function slugify(string $text): string
{
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'listing';
}


function input(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function input_int(string $key, ?int $default = null): ?int
{
    $value = input($key, '');
    if ($value === '' || $value === null) {
        return $default;
    }
    return (int) $value;
}

function input_float(string $key, ?float $default = null): ?float
{
    $value = input($key, '');
    if ($value === '' || $value === null) {
        return $default;
    }
    return (float) str_replace([' ', ','], ['', '.'], (string) $value);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_preview(): bool
{
    return (bool) config('app.preview');
}


function compare_contains(int $listingId): bool
{
    return in_array($listingId, compare_ids(), true);
}

function pagination_links(int $page, int $pages): array
{
    $links = [];
    for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 9 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 1) {
            if (end($links) !== '…') {
                $links[] = '…';
            }
            continue;
        }
        $links[] = $i;
    }
    return $links;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function listing_url(array $listing): string
{
    return '/vehicle/' . (int) $listing['id'] . '-' . $listing['slug'];
}

function seller_url(array $listing): string
{
    return !empty($listing['seller_profile_id']) ? '/seller/' . (int) $listing['seller_profile_id'] : '/sellers';
}

function sell_url(): string
{
    $user = current_user();
    if (!$user) {
        return '/register?type=seller';
    }
    return $user['role'] === 'seller' ? '/dashboard/listings/create' : '/dashboard';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : 'K';
}

function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
        'heart' => '<path d="M20.8 5.6a5.4 5.4 0 0 0-7.6 0L12 6.8l-1.2-1.2a5.4 5.4 0 1 0-7.6 7.6L12 21l8.8-7.8a5.4 5.4 0 0 0 0-7.6Z"/>',
        'compare' => '<path d="M12 3v18"/><path d="M5 7h4l-4 8h8"/><path d="M19 7h-4l4 8h-8"/>',
        'bell' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 8-3 8h18s-3-1-3-8"/><path d="M10.3 21a2 2 0 0 0 3.4 0"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'truck' => '<path d="M3 7h11v10H3z"/><path d="M14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.8"/><circle cx="17" cy="18" r="1.8"/>',
        'trailer' => '<path d="M3 8h14v8H3z"/><path d="M17 12h4"/><circle cx="7" cy="18" r="1.8"/><circle cx="13" cy="18" r="1.8"/>',
        'van' => '<path d="M3 8h10l5 4v5H3z"/><circle cx="7" cy="18" r="1.8"/><circle cx="16" cy="18" r="1.8"/>',
        'crane' => '<path d="M4 20V5h13"/><path d="M17 5v5"/><path d="M9 5v9"/><circle cx="7" cy="20" r="1.6"/>',
        'gauge' => '<path d="M4 18a8 8 0 1 1 16 0"/><path d="M12 18l4-5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.6"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.6 8-8 9-4.4-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'arrow' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M4 20h4l10-10-4-4L4 16z"/><path d="m14 6 4 4"/>',
        'trash' => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m4 18 5-5 4 4 3-3 4 4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'phone' => '<path d="M5 4h4l2 5-3 2a12 12 0 0 0 5 5l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
        'message' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-3-5.5 3 1-6.2L3 9.6l6.2-.9z"/>',
        'eye' => '<path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.6"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'grid' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
        'list' => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.3 1a7 7 0 0 0-1.7-1L14.5 3h-5l-.4 2.6a7 7 0 0 0-1.7 1l-2.3-1-2 3.4L3.1 11a7 7 0 0 0 0 2l-2 1.5 2 3.4 2.3-1a7 7 0 0 0 1.7 1l.4 2.6h5l.4-2.6a7 7 0 0 0 1.7-1l2.3 1 2-3.4-2-1.5c.1-.3.1-.7.1-1Z"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><path d="M16 5.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.6c2.2.6 3.5 2.2 3.5 5.4"/>',
        'tag' => '<path d="M3 11V4h7l10 10-7 7z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'flag' => '<path d="M5 21V4"/><path d="M5 5h11l-2 4 2 4H5"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'file' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5"/>',
        'logout' => '<path d="M10 4H5v16h5"/><path d="M14 8l4 4-4 4"/><path d="M9 12h9"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>',
        'tune' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    ];

    $path = $paths[$name] ?? $paths['grid'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function vehicle_spec_rows(array $listing): array
{
    $rows = [
        'Mileage' => $listing['mileage'] !== null ? num($listing['mileage']) . ' km' : null,
        'Engine power' => $listing['power_hp'] !== null ? num($listing['power_hp']) . ' HP' : null,
        'Engine power (kW)' => $listing['power_kw'] !== null ? num($listing['power_kw']) . ' kW' : null,
        'Engine capacity' => $listing['engine_capacity'] !== null ? num($listing['engine_capacity']) . ' cm³' : null,
        'Fuel type' => $listing['fuel_type'] ? (fuel_types()[$listing['fuel_type']] ?? ucfirst((string) $listing['fuel_type'])) : null,
        'Gearbox' => $listing['gearbox'] ? (gearbox_types()[$listing['gearbox']] ?? ucfirst((string) $listing['gearbox'])) : null,
        'Number of gears' => $listing['gears'] !== null ? (string) $listing['gears'] : null,
        'Emission class' => $listing['euro_class'] ?: null,
        'Number of axles' => $listing['axles'] !== null ? (string) $listing['axles'] : null,
        'Axle configuration' => $listing['axle_configuration'] ?: null,
        'Cab type' => $listing['cab_type'] ?: null,
        'Body type' => $listing['body_type'] ?: null,
        'Condition' => $listing['vehicle_condition'] ? (condition_types()[$listing['vehicle_condition']] ?? ucfirst((string) $listing['vehicle_condition'])) : null,
    ];

    return array_filter($rows, static fn ($value) => $value !== null && $value !== '');
}
