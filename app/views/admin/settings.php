<?php
$fields = [
    'site.name' => ['Site name', 'text'],
    'site.tagline' => ['Tagline', 'text'],
    'contact.email' => ['Contact email', 'email'],
    'contact.phone' => ['Contact phone', 'text'],
    'contact.address' => ['Contact address', 'text'],
    'footer.about' => ['Footer description', 'textarea'],
    'seo.home_title' => ['Homepage title', 'text'],
    'seo.home_description' => ['Homepage meta description', 'textarea'],
];
?>
<div class="admin-head">
    <div>
        <h1>Settings</h1>
        <p>Marketplace contact details, footer text and default SEO metadata.</p>
    </div>
</div>

<form method="post" action="/admin/settings" class="panel">
    <?= csrf_field() ?>
    <div class="form-grid">
        <?php foreach ($fields as $key => [$label, $type]): ?>
            <label class="field <?= $type === 'textarea' ? 'field--full' : '' ?>">
                <span class="field__label"><?= e($label) ?></span>
                <?php if ($type === 'textarea'): ?>
                    <textarea name="<?= e($key) ?>" rows="3"><?= e((string) ($settings[$key] ?? '')) ?></textarea>
                <?php else: ?>
                    <input type="<?= e($type) ?>" name="<?= e($key) ?>" value="<?= e((string) ($settings[$key] ?? '')) ?>">
                <?php endif; ?>
                <span class="field__hint"><?= e($key) ?></span>
            </label>
        <?php endforeach; ?>
    </div>
    <button class="btn btn-primary" type="submit">Save settings</button>
</form>

<p class="notice notice--info" style="margin-top:16px;">
    <?= icon('lock') ?>
    <span>Security settings such as session handling, password hashing and CSRF protection are configured in the application and cannot be disabled from this screen.</span>
</p>
