<?php

declare(strict_types=1);

final class AdminUserController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('users.manage');

        $q = trim((string) ($_GET['q'] ?? ''));
        $role = (string) ($_GET['role'] ?? '');

        $sql = 'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.city, u.created_at, u.last_login_at,
                       co.name AS country_name, s.company_name, s.verification_status,
                       (SELECT COUNT(*) FROM listings l WHERE l.seller_id = u.id AND l.deleted_at IS NULL) AS listing_count
                FROM users u
                LEFT JOIN countries co ON co.id = u.country_id
                LEFT JOIN sellers s ON s.user_id = u.id
                WHERE u.deleted_at IS NULL';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        if (in_array($role, ['superadmin', 'admin', 'manager', 'staff', 'seller', 'buyer'], true)) {
            $sql .= ' AND u.role = ?';
            $params[] = $role;
        } else {
            $role = '';
        }
        $sql .= ' ORDER BY u.created_at DESC LIMIT 200';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        view('admin/users', [
            'pageTitle' => 'User management — KUHANN administration',
            'users' => $stmt->fetchAll(),
            'q' => $q,
            'role' => $role,
            'isSuperAdmin' => current_user()['role'] === 'superadmin',
        ]);
    }

    public function store(): void
    {
        Auth::requireAdminArea();
        $actor = require_login();

        if ($actor['role'] !== 'superadmin') {
            abort(403, 'Only the SuperAdmin can create staff accounts.');
        }

        $name = trim((string) input('full_name'));
        $email = strtolower(trim((string) input('email')));
        $role = (string) input('role', 'staff');
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'Enter the team member name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (!in_array($role, ['admin', 'manager', 'staff'], true)) {
            $errors[] = 'Choose a staff role.';
        }
        if (strlen($password) < 10) {
            $errors[] = 'Use a password with at least 10 characters.';
        }
        if (!$errors) {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetchColumn()) {
                $errors[] = 'A user with that email already exists.';
            }
        }

        if ($errors) {
            foreach ($errors as $error) {
                flash('error', $error);
            }
            redirect('/admin/users');
        }

        $stmt = db()->prepare("INSERT INTO users (email, password_hash, full_name, role, status) VALUES (?, ?, ?, ?, 'active')");
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name, $role]);
        $newId = (int) db()->lastInsertId();

        notify($newId, 'account', 'Your KUHANN staff account is ready', 'An administrator created an account for you.', '/admin');
        audit('user.created', 'user', $newId, ['role' => $role]);

        flash('success', 'Staff account created.');
        redirect('/admin/users');
    }

    public function update(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('users.manage');
        $actor = require_login();

        $stmt = db()->prepare('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([(int) $id]);
        $target = $stmt->fetch();
        if (!$target) {
            abort(404);
        }

        $isSuper = $actor['role'] === 'superadmin';
        $targetIsStaff = in_array($target['role'], ['superadmin', 'admin', 'manager', 'staff'], true);
        $action = (string) input('action');

        if ($action === 'status') {
            $status = (string) input('status');
            if (!in_array($status, ['active', 'suspended'], true)) {
                flash('error', 'Unknown account status.');
                redirect('/admin/users');
            }
            if (!$isSuper && $targetIsStaff) {
                abort(403, 'Only the SuperAdmin can change staff accounts.');
            }
            if ((int) $target['id'] === (int) $actor['id']) {
                flash('error', 'You cannot change your own account status.');
                redirect('/admin/users');
            }
            db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, (int) $target['id']]);
            notify((int) $target['id'], 'security', 'Account status changed', 'Your account is now ' . $status . '.', '/');
            audit('user.status_changed', 'user', (int) $target['id'], ['status' => $status]);
            flash('success', 'Account status updated.');
            redirect('/admin/users');
        }

        if ($action === 'role') {
            if (!$isSuper) {
                abort(403, 'Only the SuperAdmin can assign roles.');
            }
            $newRole = (string) input('role');
            if (!in_array($newRole, ['admin', 'manager', 'staff', 'seller', 'buyer'], true)) {
                flash('error', 'Unknown role.');
                redirect('/admin/users');
            }
            if ((int) $target['id'] === (int) $actor['id']) {
                flash('error', 'You cannot change your own role.');
                redirect('/admin/users');
            }
            db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, (int) $target['id']]);
            audit('user.role_changed', 'user', (int) $target['id'], ['role' => $newRole]);
            flash('success', 'Role updated.');
            redirect('/admin/users');
        }

        flash('error', 'Unknown user action.');
        redirect('/admin/users');
    }
}
