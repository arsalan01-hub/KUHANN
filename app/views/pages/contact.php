<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Contact</span></nav>
    <div class="page-head">
        <p class="eyebrow">KUHANN</p>
        <h1>Contact us</h1>
        <p>Questions about an account, a listing or partnerships? Send a message to the KUHANN team.</p>
    </div>

    <div class="two-col" style="padding-bottom:56px;">
        <div class="panel">
            <h2 style="font-size:1.1rem;">Send a message</h2>
            <form method="post" action="/contact" novalidate>
                <?= csrf_field() ?>
                <div class="form-grid">
                    <label class="field">
                        <span class="field__label">Your name</span>
                        <input type="text" name="name" value="<?= e((string) old('name')) ?>" required>
                        <?php if (error_for('name')): ?><span class="form-error"><?= e(error_for('name')) ?></span><?php endif; ?>
                    </label>
                    <label class="field">
                        <span class="field__label">Email</span>
                        <input type="email" name="email" value="<?= e((string) old('email')) ?>" required>
                        <?php if (error_for('email')): ?><span class="form-error"><?= e(error_for('email')) ?></span><?php endif; ?>
                    </label>
                    <label class="field field--full">
                        <span class="field__label">Subject</span>
                        <input type="text" name="subject" value="<?= e((string) old('subject')) ?>" maxlength="190">
                    </label>
                    <label class="field field--full">
                        <span class="field__label">Message</span>
                        <textarea name="message" rows="6" required><?= e((string) old('message')) ?></textarea>
                        <?php if (error_for('message')): ?><span class="form-error"><?= e(error_for('message')) ?></span><?php endif; ?>
                    </label>
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('mail') ?> Send message</button>
            </form>
        </div>

        <aside style="display:flex; flex-direction:column; gap:14px;">
            <div class="panel">
                <h2 style="font-size:1.05rem;">Marketplace support</h2>
                <ul style="display:flex; flex-direction:column; gap:10px; font-size:.9rem;">
                    <?php if (setting('contact.email')): ?><li><?= icon('mail') ?> <a href="mailto:<?= e(setting('contact.email')) ?>"><?= e(setting('contact.email')) ?></a></li><?php endif; ?>
                    <?php if (setting('contact.phone')): ?><li><?= icon('phone') ?> <?= e(setting('contact.phone')) ?></li><?php endif; ?>
                    <?php if (setting('contact.address')): ?><li><?= icon('pin') ?> <?= e(setting('contact.address')) ?></li><?php endif; ?>
                </ul>
                <div class="divider"></div>
                <p class="small muted" style="margin:0;">For questions about a specific vehicle, contact the seller directly from the listing page.</p>
            </div>
            <?php if (trim((string) ($body ?? '')) !== ''): ?>
                <div class="panel prose small"><?= nl2br(e((string) $body)) ?></div>
            <?php endif; ?>
        </aside>
    </div>
</div>
