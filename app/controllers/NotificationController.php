<?php

declare(strict_types=1);

final class NotificationController
{
    public function index(): void
    {
        $user = require_login();
        $stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 200');
        $stmt->execute([(int) $user['id']]);

        view('notifications/index', [
            'pageTitle' => 'Notifications — KUHANN',
            'canonical' => absolute_url('/notifications'),
            'items' => $stmt->fetchAll(),
        ]);
    }

    public function read(string $id): void
    {
        $user = require_login();
        $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) $id, (int) $user['id']]);

        $stmt = db()->prepare('SELECT link FROM notifications WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([(int) $id, (int) $user['id']]);
        $link = (string) ($stmt->fetchColumn() ?: '');

        redirect($link !== '' ? $link : '/notifications');
    }

    public function readAll(): void
    {
        $user = require_login();
        $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([(int) $user['id']]);

        flash('success', 'All notifications marked as read.');
        redirect('/notifications');
    }
}
