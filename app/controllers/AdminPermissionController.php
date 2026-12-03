<?php

declare(strict_types=1);

final class AdminPermissionController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('permissions.manage');

        $permissions = db()->query('SELECT * FROM permissions ORDER BY group_name, name')->fetchAll();
        $assignedRows = db()->query('SELECT role, permission_id FROM role_permissions')->fetchAll();

        $assigned = [];
        foreach ($assignedRows as $row) {
            $assigned[$row['role']][(int) $row['permission_id']] = true;
        }

        view('admin/permissions', [
            'pageTitle' => 'Roles & permissions — KUHANN administration',
            'permissions' => $permissions,
            'assigned' => $assigned,
            'roles' => ['admin' => 'Administrator', 'manager' => 'Manager', 'staff' => 'Staff'],
            'isSuperAdmin' => current_user()['role'] === 'superadmin',
        ]);
    }

    public function save(): void
    {
        Auth::requireAdminArea();
        $actor = require_login();

        if ($actor['role'] !== 'superadmin') {
            abort(403, 'Only the SuperAdmin can change role permissions.');
        }

        $validIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            db()->query('SELECT id FROM permissions')->fetchAll()
        );

        $selected = $_POST['permissions'] ?? [];
        $pdo = db();
        $pdo->beginTransaction();

        try {
            foreach (['admin', 'manager', 'staff'] as $role) {
                $pdo->prepare('DELETE FROM role_permissions WHERE role = ?')->execute([$role]);

                $ids = is_array($selected) && isset($selected[$role]) && is_array($selected[$role])
                    ? array_map('intval', $selected[$role])
                    : [];

                $insert = $pdo->prepare('INSERT INTO role_permissions (role, permission_id) VALUES (?, ?)');
                foreach (array_intersect($ids, $validIds) as $permissionId) {
                    $insert->execute([$role, $permissionId]);
                }
            }
            $pdo->commit();
        } catch (Throwable) {
            $pdo->rollBack();
            flash('error', 'Permissions could not be saved.');
            redirect('/admin/permissions');
        }

        audit('permissions.updated', 'settings');
        flash('success', 'Role permissions updated.');
        redirect('/admin/permissions');
    }
}
