<div class="admin-head">
    <div>
        <h1>User management</h1>
        <p>Buyers, sellers and staff accounts. Staff accounts can only be created by the SuperAdmin.</p>
    </div>
</div>

<form method="get" action="/admin/users" class="panel" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; margin-bottom:16px;">
    <label class="field" style="margin:0; flex:1; min-width:200px;">
        <span class="field__label">Search</span>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Name or email">
    </label>
    <label class="field" style="margin:0; min-width:160px;">
        <span class="field__label">Role</span>
        <select name="role">
            <option value="">All roles</option>
            <?php foreach (['superadmin', 'admin', 'manager', 'staff', 'seller', 'buyer'] as $option): ?>
                <option value="<?= e($option) ?>" <?= $role === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn btn-navy" type="submit">Filter</button>
    <a class="btn btn-ghost" href="/admin/users">Reset</a>
</form>

<?php if ($isSuperAdmin): ?>
    <section class="panel" style="margin-bottom:16px;">
        <div class="panel__head"><h2>Create staff account</h2></div>
        <form method="post" action="/admin/users">
            <?= csrf_field() ?>
            <div class="form-grid form-grid--3">
                <label class="field">
                    <span class="field__label">Full name</span>
                    <input type="text" name="full_name" required>
                </label>
                <label class="field">
                    <span class="field__label">Email</span>
                    <input type="email" name="email" required>
                </label>
                <label class="field">
                    <span class="field__label">Role</span>
                    <select name="role">
                        <option value="admin">Administrator</option>
                        <option value="manager">Manager</option>
                        <option value="staff">Staff</option>
                    </select>
                </label>
                <label class="field">
                    <span class="field__label">Temporary password</span>
                    <input type="password" name="password" minlength="10" required>
                    <span class="field__hint">At least 10 characters. Share it securely; the user can change it after logging in.</span>
                </label>
            </div>
            <button class="btn btn-primary" type="submit"><?= icon('plus') ?> Create staff account</button>
        </form>
    </section>
<?php endif; ?>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>User</th><th>Role</th><th>Status</th><th>Country</th><th>Listings</th><th>Joined</th><th>Last login</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <strong style="font-size:.88rem;"><?= e($user['full_name']) ?></strong>
                            <div class="muted small"><?= e($user['email']) ?></div>
                            <?php if (!empty($user['company_name'])): ?><div class="muted small"><?= e($user['company_name']) ?></div><?php endif; ?>
                        </td>
                        <td><span class="pill"><?= e(status_label((string) $user['role'])) ?></span></td>
                        <td><span class="badge <?= e($user['status'] === 'active' ? 'badge--green' : 'badge--red') ?>"><?= e(status_label((string) $user['status'])) ?></span></td>
                        <td class="muted small"><?= e($user['country_name'] ?? '—') ?></td>
                        <td><?= (int) $user['listing_count'] ?></td>
                        <td class="muted small nowrap"><?= e(date_short($user['created_at'])) ?></td>
                        <td class="muted small nowrap"><?= e($user['last_login_at'] ? time_ago((string) $user['last_login_at']) : '—') ?></td>
                        <td>
                            <div class="table__actions">
                                <form method="post" action="/admin/users/<?= (int) $user['id'] ?>" style="display:flex; gap:4px;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="status" value="<?= $user['status'] === 'active' ? 'suspended' : 'active' ?>">
                                    <button class="btn btn-outline btn-sm" type="submit"><?= $user['status'] === 'active' ? 'Suspend' : 'Activate' ?></button>
                                </form>
                                <?php if ($isSuperAdmin && (int) $user['id'] !== (int) $currentUser['id']): ?>
                                    <form method="post" action="/admin/users/<?= (int) $user['id'] ?>" style="display:flex; gap:4px;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="role">
                                        <select name="role" style="padding:6px 8px; font-size:.78rem;">
                                            <?php foreach (['admin', 'manager', 'staff', 'seller', 'buyer'] as $option): ?>
                                                <option value="<?= e($option) ?>" <?= $user['role'] === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-outline btn-sm" type="submit">Set</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
