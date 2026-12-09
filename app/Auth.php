<?php

declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;
    /** @var array<int, string>|null */
    private static ?array $permissions = null;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $id = $_SESSION['user_id'] ?? null;
        if (!$id) {
            return null;
        }

        $stmt = db()->prepare(
            'SELECT u.*, c.name AS country_name, c.code AS country_code
             FROM users u
             LEFT JOIN countries c ON c.id = u.country_id
             WHERE u.id = ? AND u.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([(int) $id]);
        $user = $stmt->fetch() ?: null;

        if (!$user || $user['status'] === 'suspended') {
            unset($_SESSION['user_id']);
            return null;
        }

        self::$user = $user;
        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function sellerProfile(): ?array
    {
        $user = self::user();
        if (!$user) {
            return null;
        }
        static $cache = [];
        if (array_key_exists($user['id'], $cache)) {
            return $cache[$user['id']];
        }
        $stmt = db()->prepare('SELECT * FROM sellers WHERE user_id = ? LIMIT 1');
        $stmt->execute([(int) $user['id']]);
        $seller = $stmt->fetch() ?: null;
        $cache[$user['id']] = $seller;
        return $seller;
    }

    /**
     * @return array{0: bool, 1: string}
     */
    public static function attempt(string $email, string $password): array
    {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();

        if (!$user) {
            audit('auth.login_failed', 'user', null, ['email' => $email]);
            return [false, 'The email address or password is incorrect.'];
        }

        if ($user['locked_until'] !== null && strtotime((string) $user['locked_until']) > time()) {
            return [false, 'Too many failed attempts. Please try again in a few minutes.'];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $attempts = (int) $user['failed_attempts'] + 1;
            $lock = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
            $update = db()->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?');
            $update->execute([$attempts >= 5 ? 0 : $attempts, $lock, (int) $user['id']]);
            audit('auth.login_failed', 'user', (int) $user['id'], ['attempts' => $attempts]);
            return [false, 'The email address or password is incorrect.'];
        }

        if ($user['status'] !== 'active') {
            return [false, 'This account is not active. Please contact KUHANN support.'];
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $rehash->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
        }

        $update = db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?');
        $update->execute([(int) $user['id']]);

        self::login($user);
        audit('auth.login', 'user', (int) $user['id']);

        return [true, ''];
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        self::$user = $user;
        self::$resolved = true;
        self::$permissions = null;
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user) {
            audit('auth.logout', 'user', (int) $user['id']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$resolved = true;
        self::$permissions = null;
    }

    /**
     * @return array<int, string>
     */
    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }

        $user = self::user();
        if (!$user) {
            return self::$permissions = [];
        }

        $stmt = db()->prepare(
            'SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role = ?'
        );
        $stmt->execute([$user['role']]);

        return self::$permissions = array_map(static fn (array $row) => (string) $row['slug'], $stmt->fetchAll());
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }
        if ($user['role'] === 'superadmin') {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function requireAdminArea(): void
    {
        $user = require_login();
        if (!in_array($user['role'], ['superadmin', 'admin', 'manager', 'staff'], true)) {
            abort(403, 'The administration area is restricted to KUHANN staff.');
        }
    }
}
