<div class="container">
    <div class="dash-head" style="padding:28px 0 8px;">
        <div>
            <h1>Notifications</h1>
            <p>Listing moderation, messages, inquiries and account updates.</p>
        </div>
        <?php if ($items): ?>
            <form method="post" action="/notifications/read-all">
                <?= csrf_field() ?>
                <button class="btn btn-outline btn-sm" type="submit"><?= icon('check') ?> Mark all as read</button>
            </form>
        <?php endif; ?>
    </div>

    <div style="padding-bottom:56px; max-width:820px;">
        <?php if ($items): ?>
            <div class="notification-list">
                <?php foreach ($items as $item): ?>
                    <div class="notification <?= (int) $item['is_read'] === 0 ? 'is-unread' : '' ?>">
                        <div class="notification__body">
                            <strong><?= e($item['title']) ?></strong>
                            <?php if (!empty($item['body'])): ?><p><?= e($item['body']) ?></p><?php endif; ?>
                            <span><?= e(time_ago($item['created_at'])) ?><?= (int) $item['is_read'] === 0 ? ' · unread' : '' ?></span>
                        </div>
                        <div style="display:flex; gap:6px; align-items:flex-start; flex-wrap:wrap;">
                            <?php if (!empty($item['link'])): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e($item['link']) ?>">Open</a>
                            <?php endif; ?>
                            <?php if ((int) $item['is_read'] === 0): ?>
                                <form method="post" action="/notifications/<?= (int) $item['id'] ?>/read">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-ghost btn-sm" type="submit">Mark read</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>No notifications</h2>
                <p>You will be notified here when a listing is approved, a message arrives or an inquiry is received.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
