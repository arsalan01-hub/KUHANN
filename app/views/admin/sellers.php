<div class="admin-head">
    <div>
        <h1>Seller verification</h1>
        <p>Review seller applications and manage verification status. Only approved sellers carry the verified badge.</p>
    </div>
</div>

<div class="tabs">
    <?php foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'] as $key => $label): ?>
        <a href="/admin/sellers<?= $key ? '?status=' . e($key) : '' ?>" class="<?= $status === $key ? 'is-active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Seller</th><th>Type</th><th>Country</th><th>Listings</th><th>Status</th><th>Registered</th><th>Decision</th></tr>
            </thead>
            <tbody>
                <?php if (!$sellers): ?>
                    <tr><td colspan="7" class="muted" style="padding:22px;">No sellers in this view.</td></tr>
                <?php endif; ?>
                <?php foreach ($sellers as $seller): ?>
                    <tr>
                        <td>
                            <strong style="font-size:.88rem;"><?= e($seller['company_name']) ?></strong>
                            <div class="muted small"><?= e($seller['full_name']) ?> &middot; <?= e($seller['email']) ?></div>
                            <?php if (!empty($seller['phone'])): ?><div class="muted small"><?= e($seller['phone']) ?></div><?php endif; ?>
                        </td>
                        <td class="muted small"><?= e(ucfirst((string) $seller['seller_type'])) ?></td>
                        <td class="muted small"><?= e($seller['country_name'] ?? '—') ?></td>
                        <td><?= (int) $seller['listing_count'] ?></td>
                        <td><span class="badge <?= e(status_badge((string) $seller['verification_status'])) ?>"><?= e(status_label((string) $seller['verification_status'])) ?></span></td>
                        <td class="muted small nowrap"><?= e(date_short($seller['registered_at'])) ?></td>
                        <td>
                            <form method="post" action="/admin/sellers/<?= (int) $seller['id'] ?>/verify" style="display:flex; flex-direction:column; gap:5px; min-width:190px;">
                                <?= csrf_field() ?>
                                <select name="action" style="padding:6px 8px; font-size:.8rem;">
                                    <option value="approve">Approve</option>
                                    <option value="reject">Reject</option>
                                    <option value="suspend">Suspend</option>
                                    <option value="pending">Set pending</option>
                                </select>
                                <input type="text" name="note" placeholder="Note to seller (optional)" style="padding:6px 8px; font-size:.8rem;">
                                <button class="btn btn-outline btn-sm" type="submit">Apply</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
