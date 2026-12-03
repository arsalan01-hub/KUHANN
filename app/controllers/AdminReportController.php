<?php

declare(strict_types=1);

final class AdminReportController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('reports.manage');

        $stmt = db()->query(
            "SELECT r.*, l.title AS listing_title, l.id AS listing_id, u.full_name AS reporter_name,
                    m.body AS message_body
             FROM reports r
             LEFT JOIN listings l ON l.id = r.listing_id
             LEFT JOIN users u ON u.id = r.reporter_id
             LEFT JOIN messages m ON m.id = r.message_id
             ORDER BY FIELD(r.status, 'open', 'reviewing', 'resolved', 'dismissed'), r.created_at DESC
             LIMIT 100"
        );

        view('admin/reports', [
            'pageTitle' => 'Reports — KUHANN administration',
            'items' => $stmt->fetchAll(),
        ]);
    }

    public function status(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('reports.manage');

        $status = (string) input('status');
        if (!in_array($status, ['open', 'reviewing', 'resolved', 'dismissed'], true)) {
            flash('error', 'Unknown report status.');
            redirect('/admin/reports');
        }

        $stmt = db()->prepare('UPDATE reports SET status = ?, resolved_at = ?, resolved_by = ? WHERE id = ?');
        $stmt->execute([
            $status,
            in_array($status, ['resolved', 'dismissed'], true) ? date('Y-m-d H:i:s') : null,
            (int) current_user()['id'],
            (int) $id,
        ]);

        audit('report.status_changed', 'report', (int) $id, ['to' => $status]);
        flash('success', 'Report updated.');
        redirect('/admin/reports');
    }

    public function messages(): void
    {
        Auth::requireAdminArea();
        require_permission('messages.moderate');

        $stmt = db()->query(
            'SELECT m.*, u.full_name AS sender_name, c.listing_id, l.title AS listing_title,
                    (SELECT COUNT(*) FROM reports r WHERE r.message_id = m.id) AS report_count
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             JOIN conversations c ON c.id = m.conversation_id
             JOIN listings l ON l.id = c.listing_id
             WHERE m.deleted_at IS NULL
             ORDER BY m.created_at DESC
             LIMIT 100'
        );

        view('admin/messages', [
            'pageTitle' => 'Message moderation — KUHANN administration',
            'items' => $stmt->fetchAll(),
        ]);
    }

    public function deleteMessage(string $id): void
    {
        Auth::requireAdminArea();
        require_permission('messages.moderate');

        $stmt = db()->prepare('UPDATE messages SET deleted_at = NOW() WHERE id = ?');
        $stmt->execute([(int) $id]);

        audit('message.moderated', 'message', (int) $id, ['action' => 'soft_delete']);
        flash('success', 'Message hidden from the conversation.');
        redirect('/admin/messages');
    }
}
