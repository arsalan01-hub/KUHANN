<?php

declare(strict_types=1);

final class AdminSettingsController
{
    public function index(): void
    {
        Auth::requireAdminArea();
        require_permission('settings.manage');

        view('admin/settings', [
            'pageTitle' => 'Settings — KUHANN administration',
            'settings' => settings_all(),
        ]);
    }

    public function save(): void
    {
        Auth::requireAdminArea();
        require_permission('settings.manage');

        $allowed = [
            'site.name', 'site.tagline', 'contact.email', 'contact.phone', 'contact.address',
            'footer.about', 'seo.home_title', 'seo.home_description',
        ];

        $stmt = db()->prepare(
            'INSERT INTO website_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        foreach ($allowed as $key) {
            if (array_key_exists($key, $_POST)) {
                $stmt->execute([$key, trim((string) $_POST[$key])]);
            }
        }

        audit('settings.updated', 'settings');
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }
}
