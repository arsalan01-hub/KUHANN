<?php
$lastIncoming = null;
foreach ($messages as $message) {
    if ((int) $message['sender_id'] !== (int) $currentUser['id']) {
        $lastIncoming = $message;
    }
}
?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/messages">Messages</a><span>/</span><span><?= e($otherName) ?></span></nav>

    <div style="padding:20px 0 56px; max-width:900px;">
        <div class="thread">
            <div class="thread__head">
                <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                    <div>
                        <h1><?= e($otherName) ?></h1>
                        <p>
                            About
                            <a href="/vehicle/<?= (int) $conversation['listing_id'] ?>-<?= e($conversation['listing_slug']) ?>"><?= e($conversation['listing_title']) ?></a>
                        </p>
                    </div>
                    <a class="btn btn-outline btn-sm" href="/messages">All messages</a>
                </div>
            </div>

            <div class="thread__body">
                <?php if (!$messages): ?>
                    <p class="muted">No messages in this conversation yet.</p>
                <?php endif; ?>
                <?php foreach ($messages as $message): ?>
                    <?php $mine = (int) $message['sender_id'] === (int) $currentUser['id']; ?>
                    <div class="message <?= $mine ? 'message--mine' : '' ?>">
                        <?= nl2br(e((string) $message['body'])) ?>
                        <span class="message__meta"><?= e($mine ? 'You' : $message['sender_name']) ?> &middot; <?= e(date_short($message['created_at'])) ?> <?= e(date('H:i', strtotime((string) $message['created_at']))) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <form class="thread__reply" method="post" action="/messages/<?= (int) $conversation['id'] ?>/send">
                <?= csrf_field() ?>
                <label class="field" style="flex:1; margin:0;">
                    <span class="field__label">Reply</span>
                    <textarea name="body" rows="2" placeholder="Write your message…" required></textarea>
                </label>
                <button class="btn btn-primary" type="submit">Send</button>
            </form>
        </div>

        <?php if ($lastIncoming): ?>
            <details class="panel" style="margin-top:14px;">
                <summary class="muted small" style="cursor:pointer;">Report this conversation</summary>
                <form method="post" action="/reports" style="margin-top:12px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="message_id" value="<?= (int) $lastIncoming['id'] ?>">
                    <label class="field">
                        <span class="field__label">Reason</span>
                        <select name="reason" required>
                            <option value="Spam">Spam</option>
                            <option value="Abusive language">Abusive language</option>
                            <option value="Attempted fraud">Attempted fraud</option>
                            <option value="Other">Other</option>
                        </select>
                    </label>
                    <label class="field">
                        <span class="field__label">Details (optional)</span>
                        <textarea name="details" rows="2"></textarea>
                    </label>
                    <button class="btn btn-danger btn-sm" type="submit">Send report</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
</div>
