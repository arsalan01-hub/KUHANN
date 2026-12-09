<div class="container">
    <div class="dash">
        <?php partial('account-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>My inquiries</h1>
                    <p>Inquiries you sent to sellers, with their current status.</p>
                </div>
            </div>

            <?php if ($items): ?>
                <div class="panel" style="padding:0; overflow:hidden;">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Vehicle</th>
                                    <th>Your message</th>
                                    <th>Status</th>
                                    <th>Sent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <a href="/vehicle/<?= (int) $item['listing_id'] ?>-<?= e($item['slug']) ?>"><?= e($item['title']) ?></a>
                                        </td>
                                        <td class="muted small"><?= e(mb_substr((string) $item['message'], 0, 120)) ?><?= mb_strlen((string) $item['message']) > 120 ? '…' : '' ?></td>
                                        <td><span class="badge <?= e(status_badge((string) $item['status'])) ?>"><?= e(status_label((string) $item['status'])) ?></span></td>
                                        <td class="muted small"><?= e(date_short($item['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No inquiries yet</h2>
                    <p>Open a vehicle and use “Send an inquiry” to contact the seller.</p>
                    <a class="btn btn-navy" href="/search">Browse vehicles</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
