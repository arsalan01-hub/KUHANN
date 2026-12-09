<div class="admin-head">
    <div>
        <h1>Reports</h1>
        <p>Listing and message reports submitted by marketplace members.</p>
    </div>
</div>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Reported</th><th>Reason</th><th>Details</th><th>Reporter</th><th>Status</th><th>Created</th><th>Decision</th></tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="7" class="muted" style="padding:22px;">No reports submitted.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <?php if (!empty($item['listing_id'])): ?>
                                <a href="/admin/listings/<?= (int) $item['listing_id'] ?>"><?= e($item['listing_title'] ?? 'Listing') ?></a>
                            <?php elseif (!empty($item['message_id'])): ?>
                                <span class="muted small">Message #<?= (int) $item['message_id'] ?></span>
                                <div class="muted small"><?= e(mb_substr((string) ($item['message_body'] ?? ''), 0, 90)) ?></div>
                            <?php else: ?>
                                <span class="muted small">Removed content</span>
                            <?php endif; ?>
                        </td>
                        <td><strong style="font-size:.85rem;"><?= e($item['reason']) ?></strong></td>
                        <td class="muted small" style="max-width:280px;"><?= e(mb_substr((string) ($item['details'] ?? ''), 0, 160)) ?></td>
                        <td class="muted small"><?= e($item['reporter_name'] ?? 'Guest') ?></td>
                        <td><span class="badge <?= e(status_badge((string) $item['status'])) ?>"><?= e(status_label((string) $item['status'])) ?></span></td>
                        <td class="muted small nowrap"><?= e(time_ago($item['created_at'])) ?></td>
                        <td>
                            <form method="post" action="/admin/reports/<?= (int) $item['id'] ?>/status" style="display:flex; gap:4px;">
                                <?= csrf_field() ?>
                                <select name="status" style="padding:6px 8px; font-size:.78rem;">
                                    <?php foreach (['open', 'reviewing', 'resolved', 'dismissed'] as $option): ?>
                                        <option value="<?= e($option) ?>" <?= $item['status'] === $option ? 'selected' : '' ?>><?= e(status_label($option)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-outline btn-sm" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
