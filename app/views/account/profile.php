<?php
$bio = '';
if ($currentUser['role'] === 'buyer') {
    $stmt = db()->prepare('SELECT bio FROM buyer_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([(int) $currentUser['id']]);
    $bio = (string) ($stmt->fetchColumn() ?: '');
}
?>
<div class="container">
    <div class="dash">
        <?php partial('account-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Profile settings</h1>
                    <p>Keep your contact details up to date so sellers can reach you.</p>
                </div>
            </div>

            <section class="panel">
                <div class="panel__head"><h2>Personal details</h2></div>
                <form method="post" action="/account/profile">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Full name</span>
                            <input type="text" name="full_name" value="<?= e((string) $currentUser['full_name']) ?>" required>
                        </label>
                        <label class="field">
                            <span class="field__label">Email address</span>
                            <input type="email" value="<?= e((string) $currentUser['email']) ?>" disabled>
                            <span class="field__hint">Email changes are handled by KUHANN support.</span>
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
                        <?php if ($currentUser['role'] === 'buyer'): ?>
                            <label class="field field--full">
                                <span class="field__label">About you (optional)</span>
                                <textarea name="bio" rows="3" placeholder="What kind of vehicles are you looking for?"><?= e($bio) ?></textarea>
                            </label>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-primary" type="submit">Save changes</button>
                </form>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Password</h2></div>
                <form method="post" action="/account/password">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <label class="field">
                            <span class="field__label">Current password</span>
                            <input type="password" name="current_password" required autocomplete="current-password">
                        </label>
                        <label class="field">
                            <span class="field__label">New password</span>
                            <input type="password" name="password" required autocomplete="new-password">
                        </label>
                        <label class="field">
                            <span class="field__label">Confirm new password</span>
                            <input type="password" name="password_confirmation" required autocomplete="new-password">
                        </label>
                    </div>
                    <button class="btn btn-navy" type="submit"><?= icon('lock') ?> Update password</button>
                </form>
            </section>
        </div>
    </div>
</div>
