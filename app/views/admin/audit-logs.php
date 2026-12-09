<div class="admin-head">
    <div>
        <h1>Audit logs</h1>
        <p><?= (int) $total ?> recorded actions. Logins, moderation decisions, profile changes and permission updates are all tracked.</p>
    </div>
</div>

<form method="get" action="/admin/audit-logs" class="panel" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; margin-bottom:16px;">
    <label class="field" style="margin:0; flex:1; min-width:220px;">
        <span class="field__label">Action contains</span>
        <input type="search" name="action" value="<?= e($action) ?>" placeholder="e.g. listing.moderated">
    </label>
    <button class="btn btn-navy" type="submit">Filter</button>
    <a class="btn btn-ghost" href="/admin/audit-logs">Reset</a>
</form>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="5" class="muted" style="padding:22px;">No audit entries match.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $entry): ?>
                    <tr>
                        <td class="muted small nowrap"><?= e(date('d M Y H:i', strtotime((string) $entry['created_at']))) ?></td>
                        <td class="small"><?= e($entry['full_name'] ?? 'System') ?><?= !empty($entry['role']) ? ' (' . e(status_label((string) $entry['role'])) . ')' : '' ?></td>
                        <td><strong style="font-size:.84rem;"><?= e($entry['action']) ?></strong></td>
                        <td class="muted small"><?= e((string) ($entry['entity_type'] ?? '')) ?><?= !empty($entry['entity_id']) ? ' #' . (int) $entry['entity_id'] : '' ?></td>
                        <td class="muted small"><?= e((string) ($entry['ip'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php partial('pagination', ['page' => $page, 'pages' => $pages]); ?>
