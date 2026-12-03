<?php

declare(strict_types=1);

final class AdminAuditController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('audit.view');

        $action = trim((string) ($_GET['action'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;

        $where = '1 = 1';
        $params = [];
        if ($action !== '') {
            $where = 'a.action LIKE ?';
            $params[] = '%' . $action . '%';
        }

        $count = db()->prepare('SELECT COUNT(*) FROM audit_logs a WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $stmt = db()->prepare(
            'SELECT a.*, u.full_name, u.role FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE ' . $where . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        $stmt->execute($params);

        view('admin/audit-logs', [
            'pageTitle' => 'Audit logs — KUHANN administration',
            'items' => $stmt->fetchAll(),
            'action' => $action,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }
}
