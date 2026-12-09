<div class="container">
    <div class="dash">
        <?php partial('seller-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Inquiries</h1>
                    <p>Buyer inquiries sent from your published listings.</p>
                </div>
            </div>

            <?php if ($items): ?>
                <div class="panel" style="padding:0; overflow:hidden;">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Vehicle</th><th>Buyer</th><th>Contact</th><th>Message</th><th>Status</th><th>Received</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $inquiry): ?>
                                    <tr>
                                        <td><a href="/vehicle/<?= (int) $inquiry['listing_id'] ?>-<?= e($inquiry['slug'] ?? '') ?>"><?= e($inquiry['title']) ?></a></td>
                                        <td><?= e($inquiry['name']) ?></td>
                                        <td class="small">
                                            <a href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a>
                                            <?php if (!empty($inquiry['phone'])): ?><br><span class="muted"><?= e($inquiry['phone']) ?></span><?php endif; ?>
                                        </td>
                                        <td class="small" style="max-width:320px;"><?= nl2br(e((string) $inquiry['message'])) ?></td>
                                        <td><span class="badge <?= e(status_badge((string) $inquiry['status'])) ?>"><?= e(status_label((string) $inquiry['status'])) ?></span></td>
                                        <td class="muted small nowrap"><?= e(time_ago($inquiry['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No inquiries yet</h2>
                    <p>When a buyer sends an inquiry about one of your listings it will appear here.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
