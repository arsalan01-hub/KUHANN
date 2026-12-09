<div class="admin-head">
    <div>
        <h1>Roles & permissions</h1>
        <p>Permissions are enforced on the server for every administrative action. The SuperAdmin always has full access.</p>
    </div>
</div>

<?php if (!$isSuperAdmin): ?>
    <p class="notice"><?= icon('lock') ?> Only the SuperAdmin can change role permissions. You can review the current matrix below.</p>
<?php endif; ?>

<form method="post" action="/admin/permissions">
    <?= csrf_field() ?>
    <div class="panel" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <?php foreach ($roles as $roleLabel): ?>
                            <th style="text-align:center;"><?= e($roleLabel) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissions as $permission): ?>
                        <tr>
                            <td>
                                <strong style="font-size:.86rem;"><?= e($permission['name']) ?></strong>
                                <div class="muted small"><?= e($permission['slug']) ?> &middot; <?= e($permission['group_name']) ?></div>
                            </td>
                            <?php foreach ($roles as $roleKey => $roleLabel): ?>
                                <td style="text-align:center;">
                                    <input type="checkbox"
                                           name="permissions[<?= e($roleKey) ?>][]"
                                           value="<?= (int) $permission['id'] ?>"
                                           <?= isset($assigned[$roleKey][(int) $permission['id']]) ? 'checked' : '' ?>
                                           <?= $isSuperAdmin ? '' : 'disabled' ?>>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($isSuperAdmin): ?>
        <div style="margin-top:14px;">
            <button class="btn btn-primary" type="submit">Save permissions</button>
        </div>
    <?php endif; ?>
</form>
