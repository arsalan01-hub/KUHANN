<div class="container">
    <div class="dash-head" style="padding:28px 0 4px;">
        <div>
            <h1>Messages</h1>
            <p>Conversations about listings between buyers and sellers.</p>
        </div>
        <a class="btn btn-outline btn-sm" href="/account"><?= icon('user') ?> My account</a>
    </div>

    <div class="messaging">
        <div class="conversation-list">
            <?php if ($conversations): ?>
                <?php foreach ($conversations as $conversation): ?>
                    <a class="conversation-item" href="/messages/<?= (int) $conversation['id'] ?>">
                        <strong>
                            <?= e($conversation['other_name']) ?>
                            <?php if ((int) $conversation['unread'] > 0): ?>
                                <span class="badge badge--accent" style="margin-left:6px;"><?= (int) $conversation['unread'] ?> new</span>
                            <?php endif; ?>
                        </strong>
                        <span><?= e($conversation['listing_title']) ?></span>
                        <span><?= e(mb_substr((string) ($conversation['last_message'] ?? ''), 0, 70)) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted" style="padding:18px; margin:0;">No conversations yet. Open a vehicle and use “Message the seller”.</p>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h2 style="font-size:1.05rem;">Conversation</h2>
            <p class="muted" style="margin:0;">Select a conversation from the list to read it and reply. Only you, the other participant and authorised KUHANN moderators can access a conversation.</p>
        </div>
    </div>
</div>
