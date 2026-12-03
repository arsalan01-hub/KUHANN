<div class="auth-card">
    <h1>Choose a new password</h1>
    <p>Set a password with at least 8 characters.</p>

    <form method="post" action="/reset-password" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="hidden" name="email" value="<?= e($email) ?>">

        <label class="field">
            <span class="field__label">New password</span>
            <input type="password" name="password" required autocomplete="new-password">
            <?php if (error_for('password')): ?><span class="form-error"><?= e(error_for('password')) ?></span><?php endif; ?>
        </label>
        <label class="field">
            <span class="field__label">Confirm new password</span>
            <input type="password" name="password_confirmation" required autocomplete="new-password">
            <?php if (error_for('password_confirmation')): ?><span class="form-error"><?= e(error_for('password_confirmation')) ?></span><?php endif; ?>
        </label>
        <?php if (error_for('token')): ?><p class="form-error"><?= e(error_for('token')) ?></p><?php endif; ?>
        <button class="btn btn-primary btn-block" type="submit">Update password</button>
    </form>

    <p class="auth-switch"><a href="/login">Back to log in</a></p>
</div>
