<div class="auth-card">
    <h1>Reset your password</h1>
    <p>Enter the email address on your account and we will generate a reset link.</p>

    <form method="post" action="/forgot-password" novalidate>
        <?= csrf_field() ?>
        <label class="field">
            <span class="field__label">Email address</span>
            <input type="email" name="email" value="<?= e((string) old('email')) ?>" required>
        </label>
        <button class="btn btn-primary btn-block" type="submit">Generate reset link</button>
    </form>

    <?php if (!empty($_SESSION['_reset_link'])): ?>
        <?php $resetLink = $_SESSION['_reset_link']; unset($_SESSION['_reset_link']); ?>
        <div class="notice" style="margin-top:16px; display:block;">
            <strong>Email delivery is not configured in this environment.</strong>
            <p class="small" style="margin:6px 0 0;">Use this one-time link to continue:</p>
            <p class="small" style="word-break:break-all;"><a href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a></p>
        </div>
    <?php endif; ?>

    <p class="auth-switch"><a href="/login">Back to log in</a></p>
</div>
