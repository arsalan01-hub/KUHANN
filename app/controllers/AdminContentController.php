<?php

declare(strict_types=1);

final class AdminContentController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('content.manage');

        $sections = db()->query('SELECT * FROM homepage_sections ORDER BY sort_order, id')->fetchAll();

        view('admin/content', [
            'pageTitle' => 'Content — KUHANN administration',
            'sections' => $sections,
            'settings' => settings_all(),
        ]);
    }

    public function save(): void
    {
        Auth::requireAdminArea();
        require_permission('content.manage');

        $sectionStmt = db()->prepare(
            'INSERT INTO homepage_sections (section_key, title, subtitle, body, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), subtitle = VALUES(subtitle),
                body = VALUES(body), is_active = VALUES(is_active), sort_order = VALUES(sort_order)'
        );

        $sections = $_POST['sections'] ?? [];
        if (is_array($sections)) {
            foreach ($sections as $key => $values) {
                if (!is_array($values)) {
                    continue;
                }
                $sectionStmt->execute([
                    preg_replace('/[^a-z0-9_]/', '', (string) $key),
                    trim((string) ($values['title'] ?? '')),
                    trim((string) ($values['subtitle'] ?? '')),
                    trim((string) ($values['body'] ?? '')),
                    !empty($values['is_active']) ? 1 : 0,
                    (int) ($values['sort_order'] ?? 0),
                ]);
            }
        }

        $pageKeys = [
            'page.about_title', 'page.about_body', 'page.contact_body',
            'page.privacy_title', 'page.privacy_body', 'page.terms_title', 'page.terms_body',
        ];
        $settingStmt = db()->prepare(
            'INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($pageKeys as $key) {
            if (array_key_exists($key, $_POST)) {
                $settingStmt->execute([$key, trim((string) $_POST[$key])]);
            }
        }

        audit('content.updated', 'content');
        flash('success', 'Website content saved.');
        redirect('/admin/content');
    }
}
