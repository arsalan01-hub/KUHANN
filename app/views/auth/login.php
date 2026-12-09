<div class="auth-card">
    <h1>Log in to KUHANN</h1>
    <p>Manage your listings, favourites, saved searches and messages.</p>

    <form method="post" action="/login" novalidate>
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Email address</span>
            <input type="email" name="email" value="<?= e((string) old('email')) ?>" autocomplete="email" required autofocus>
        </label>
        <label class="field">
            <span class="field__label">Password</span>
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Log in</button>
    </form>

    <p class="auth-switch"><a href="/forgot-password">Forgot your password?</a></p>
    <p class="auth-switch">New to KUHANN? <a href="/register">Create an account</a></p>

    <?php if (is_preview()): ?>
        <div class="notice notice--info" style="margin-top:18px; display:block;">
            <strong>Preview environment.</strong>
            <p class="small" style="margin:6px 0 0;">
                The marketplace database starts empty. Run
                <code>php bin/seed.php --reference-only</code> to create the development accounts:<br>
                SuperAdmin <code>admin@kuhann.com</code> &middot; Seller <code>seller@kuhann.com</code> &middot; Buyer <code>buyer@kuhann.com</code>.
                Passwords are listed in the project README.
            </p>
        </div>
    <?php endif; ?>
</div>
