<div class="admin-head">
    <div>
        <h1>Message moderation</h1>
        <p>The most recent buyer–seller messages. Hiding a message removes it from the conversation for both participants.</p>
    </div>
</div>

<div class="panel" style="padding:0; overflow:hidden;">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Sender</th><th>Message</th><th>Listing</th><th>Sent</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (!$items): ?>
                    <tr><td colspan="5" class="muted" style="padding:22px;">No messages yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="muted small"><?= e($item['sender_name']) ?></td>
                        <td class="small" style="max-width:420px;"><?= e(mb_substr((string) $item['body'], 0, 220)) ?><?= mb_strlen((string) $item['body']) > 220 ? '…' : '' ?></td>
                        <td class="muted small">
                            <a href="/admin/listings/<?= (int) $item['listing_id'] ?>"><?= e($item['listing_title']) ?></a>
                        </td>
                        <td class="muted small nowrap"><?= e(time_ago($item['created_at'])) ?></td>
                        <td>
                            <form method="post" action="/admin/messages/<?= (int) $item['id'] ?>/delete" data-confirm="Hide this message from the conversation?">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger btn-sm" type="submit">Hide</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
