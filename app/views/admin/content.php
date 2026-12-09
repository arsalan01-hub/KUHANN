<?php
$pageFields = [
    'page.about_title' => 'About page title',
    'page.about_body' => 'About page content',
    'page.contact_body' => 'Contact page introduction',
    'page.privacy_title' => 'Privacy policy title',
    'page.privacy_body' => 'Privacy policy content',
    'page.terms_title' => 'Terms title',
    'page.terms_body' => 'Terms and conditions content',
];
?>
<div class="admin-head">
    <div>
        <h1>Website content</h1>
        <p>Homepage messaging and the public information pages. Plain text with line breaks.</p>
    </div>
</div>

<form method="post" action="/admin/content">
    <?= csrf_field() ?>

    <section class="panel" style="margin-bottom:16px;">
        <div class="panel__head"><h2>Homepage sections</h2></div>
        <?php foreach ($sections as $section): ?>
            <fieldset class="form-section">
                <legend><?= e($section['section_key']) ?></legend>
                <div class="form-grid">
                    <label class="field">
                        <span class="field__label">Title</span>
                        <input type="text" name="sections[<?= e($section['section_key']) ?>][title]" value="<?= e((string) $section['title']) ?>">
                    </label>
                    <label class="field">
                        <span class="field__label">Subtitle</span>
                        <input type="text" name="sections[<?= e($section['section_key']) ?>][subtitle]" value="<?= e((string) $section['subtitle']) ?>">
                    </label>
                    <label class="field field--full">
                        <span class="field__label">Body</span>
                        <textarea name="sections[<?= e($section['section_key']) ?>][body]" rows="4"><?= e((string) $section['body']) ?></textarea>
                    </label>
                    <label class="field">
                        <span class="field__label">Order</span>
                        <input type="number" name="sections[<?= e($section['section_key']) ?>][sort_order]" value="<?= (int) $section['sort_order'] ?>">
                    </label>
                    <label class="field" style="flex-direction:row; align-items:center; gap:8px;">
                        <input type="hidden" name="sections[<?= e($section['section_key']) ?>][is_active]" value="0">
                        <input type="checkbox" name="sections[<?= e($section['section_key']) ?>][is_active]" value="1" <?= (int) $section['is_active'] === 1 ? 'checked' : '' ?>>
                        <span class="field__label" style="margin:0;">Visible on homepage</span>
                    </label>
                </div>
            </fieldset>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <div class="panel__head"><h2>Information pages</h2></div>
        <div class="form-grid">
            <?php foreach ($pageFields as $key => $label): ?>
                <label class="field <?= str_ends_with($key, '_body') ? 'field--full' : '' ?>">
                    <span class="field__label"><?= e($label) ?></span>
                    <?php if (str_ends_with($key, '_body')): ?>
                        <textarea name="<?= e($key) ?>" rows="7"><?= e((string) ($settings[$key] ?? '')) ?></textarea>
                    <?php else: ?>
                        <input type="text" name="<?= e($key) ?>" value="<?= e((string) ($settings[$key] ?? '')) ?>">
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="form-actions" style="margin-top:14px; border:0;">
        <button class="btn btn-primary" type="submit">Save content</button>
    </div>
</form>
