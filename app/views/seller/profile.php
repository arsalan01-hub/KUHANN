<?php $status = $seller['verification_status'] ?? 'pending'; ?>
<div class="container">
    <div class="dash">
        <?php partial('seller-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Company profile</h1>
                    <p>This information appears on your public seller profile and on your listings.</p>
                </div>
                <span class="badge <?= e(status_badge($status)) ?>"><?= e(status_label($status)) ?></span>
            </div>

            <?php if ($status !== 'approved'): ?>
                <p class="notice"><?= icon('shield') ?> Your company profile is <strong><?= e(strtolower(status_label($status))) ?></strong>. The KUHANN team reviews seller accounts before the verified badge is shown.</p>
            <?php endif; ?>

            <section class="panel">
                <form method="post" action="/dashboard/profile" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Contact name</span>
                            <input type="text" name="full_name" value="<?= e((string) $currentUser['full_name']) ?>" required>
                        </label>
                        <label class="field">
                            <span class="field__label">Company name</span>
                            <input type="text" name="company_name" value="<?= e((string) ($seller['company_name'] ?? '')) ?>" required>
                        </label>
                        <label class="field">
                            <span class="field__label">Seller type</span>
                            <select name="seller_type">
                                <?php foreach (['dealer' => 'Dealer', 'company' => 'Company', 'private' => 'Private seller'] as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= ($seller['seller_type'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">Website</span>
                            <input type="url" name="website" value="<?= e((string) ($seller['website'] ?? '')) ?>" placeholder="https://">
                        </label>
                        <label class="field">
                            <span class="field__label">Phone</span>
                            <input type="tel" name="phone" value="<?= e((string) $currentUser['phone']) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Country</span>
                            <select name="country_id">
                                <option value="">Select country</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?= (int) $country['id'] ?>" <?= (int) $currentUser['country_id'] === (int) $country['id'] ? 'selected' : '' ?>><?= e($country['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span class="field__label">City</span>
                            <input type="text" name="city" value="<?= e((string) $currentUser['city']) ?>">
                        </label>
                        <label class="field">
                            <span class="field__label">Company logo</span>
                            <input type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                            <span class="field__hint">JPG, PNG or WebP up to 6 MB.</span>
                        </label>
                        <label class="field field--full">
                            <span class="field__label">Company description</span>
                            <textarea name="description" rows="5" placeholder="Tell buyers about your inventory, experience and locations."><?= e((string) ($seller['description'] ?? '')) ?></textarea>
                        </label>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Save profile</button>
                        <?php if ($status === 'approved'): ?>
                            <a class="btn btn-outline" href="/seller/<?= (int) ($seller['id'] ?? 0) ?>">View public profile</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Password</h2></div>
                <form method="post" action="/account/password">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Current password</span>
                            <input type="password" name="current_password" required>
                        </label>
                        <label class="field">
                            <span class="field__label">New password</span>
                            <input type="password" name="password" required>
                        </label>
                        <label class="field">
                            <span class="field__label">Confirm new password</span>
                            <input type="password" name="password_confirmation" required>
                        </label>
                    </div>
                    <button class="btn btn-navy" type="submit"><?= icon('lock') ?> Update password</button>
                </form>
            </section>
        </div>
    </div>
</div>
