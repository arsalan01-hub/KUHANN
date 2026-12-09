<?php $isSeller = ($type ?? 'buyer') === 'seller'; ?>
<div class="auth-card">
    <h1>Create your account</h1>
    <p>Buyers save vehicles and searches. Sellers publish vehicles to the marketplace.</p>

    <form method="post" action="/register" novalidate>
        <?= csrf_field() ?>
        <div class="type-switch">
            <label>
                <input type="radio" name="type" value="buyer" <?= !$isSeller ? 'checked' : '' ?> data-account-type>
                <span>I'm buying</span>
            </label>
            <label>
                <input type="radio" name="type" value="seller" <?= $isSeller ? 'checked' : '' ?> data-account-type>
                <span>I'm selling</span>
            </label>
        </div>

        <div class="form-grid">
            <label class="field">
                <span class="field__label">Full name</span>
                <input type="text" name="full_name" value="<?= e((string) old('full_name')) ?>" required>
                <?php if (error_for('full_name')): ?><span class="form-error"><?= e(error_for('full_name')) ?></span><?php endif; ?>
            </label>
            <label class="field">
                <span class="field__label">Phone</span>
                <input type="tel" name="phone" value="<?= e((string) old('phone')) ?>">
            </label>
            <label class="field field--full">
                <span class="field__label">Email address</span>
                <input type="email" name="email" value="<?= e((string) old('email')) ?>" required autocomplete="email">
                <?php if (error_for('email')): ?><span class="form-error"><?= e(error_for('email')) ?></span><?php endif; ?>
            </label>
            <label class="field">
                <span class="field__label">Country</span>
                <select name="country_id" required>
                    <option value="">Select country</option>
                    <?php foreach ($countries as $country): ?>
                        <option value="<?= (int) $country['id'] ?>" <?= (string) old('country_id') === (string) $country['id'] ? 'selected' : '' ?>><?= e($country['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (error_for('country_id')): ?><span class="form-error"><?= e(error_for('country_id')) ?></span><?php endif; ?>
            </label>
            <label class="field">
                <span class="field__label">City</span>
                <input type="text" name="city" value="<?= e((string) old('city')) ?>">
            </label>
            <label class="field">
                <span class="field__label">Password</span>
                <input type="password" name="password" required autocomplete="new-password">
                <?php if (error_for('password')): ?><span class="form-error"><?= e(error_for('password')) ?></span><?php endif; ?>
            </label>
            <label class="field">
                <span class="field__label">Confirm password</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password">
                <?php if (error_for('password_confirmation')): ?><span class="form-error"><?= e(error_for('password_confirmation')) ?></span><?php endif; ?>
            </label>
        </div>

        <div data-seller-fields style="display:<?= $isSeller ? 'block' : 'none' ?>;">
            <div class="divider"></div>
            <p class="field__label">Seller details</p>
            <div class="form-grid">
                <label class="field">
                    <span class="field__label">Company name</span>
                    <input type="text" name="company_name" value="<?= e((string) old('company_name')) ?>">
                    <?php if (error_for('company_name')): ?><span class="form-error"><?= e(error_for('company_name')) ?></span><?php endif; ?>
                </label>
                <label class="field">
                    <span class="field__label">Seller type</span>
                    <select name="seller_type">
                        <option value="dealer">Dealer</option>
                        <option value="company">Company</option>
                        <option value="private">Private seller</option>
                    </select>
                </label>
                <label class="field field--full">
                    <span class="field__label">Company website (optional)</span>
                    <input type="url" name="website" value="<?= e((string) old('website')) ?>" placeholder="https://">
                </label>
                <label class="field field--full">
                    <span class="field__label">Company description</span>
                    <textarea name="description" rows="3" placeholder="What do you sell, where are you based?"><?= e((string) old('description')) ?></textarea>
                </label>
            </div>
            <p class="notice"><?= icon('shield') ?> Seller accounts are reviewed by the KUHANN team. You can prepare listings while verification is pending.</p>
        </div>

        <button class="btn btn-primary btn-block" type="submit" style="margin-top:8px;">Create account</button>
    </form>

    <p class="auth-switch">Already registered? <a href="/login">Log in</a></p>
</div>

<script>
document.querySelectorAll('[data-account-type]').forEach(function (input) {
    input.addEventListener('change', function () {
        var fields = document.querySelector('[data-seller-fields]');
        if (fields) {
            fields.style.display = input.value === 'seller' && input.checked ? 'block' : 'none';
        }
    });
});
</script>
