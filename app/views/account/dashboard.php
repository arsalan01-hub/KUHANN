<?php
$firstName = explode(' ', trim((string) $currentUser['full_name']))[0];
?>
<div class="container">
    <div class="dash">
        <?php partial('account-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Hello, <?= e($firstName) ?></h1>
                    <p>Your saved vehicles, searches and conversations in one place.</p>
                </div>
                <a class="btn btn-outline btn-sm" href="/search"><?= icon('search') ?> Browse vehicles</a>
            </div>

            <div class="stat-grid">
                <a class="stat-card" href="/account/favorites">
                    <span class="stat-card__label">Favourites</span>
                    <span class="stat-card__value"><?= (int) $counts['favorites'] ?></span>
                </a>
                <a class="stat-card" href="/account/saved-searches">
                    <span class="stat-card__label">Saved searches</span>
                    <span class="stat-card__value"><?= (int) $counts['saved_searches'] ?></span>
                </a>
                <a class="stat-card" href="/account/inquiries">
                    <span class="stat-card__label">Inquiries sent</span>
                    <span class="stat-card__value"><?= (int) $counts['inquiries'] ?></span>
                </a>
                <a class="stat-card" href="/messages">
                    <span class="stat-card__label">Unread messages</span>
                    <span class="stat-card__value"><?= (int) $counts['unread_messages'] ?></span>
                </a>
            </div>

            <section class="panel">
                <div class="panel__head">
                    <h2>Latest notifications</h2>
                    <a class="section__link" href="/notifications">View all <?= icon('arrow') ?></a>
                </div>
                <?php if ($notifications): ?>
                    <div class="notification-list">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="notification <?= $notification['is_read'] ? '' : 'is-unread' ?>">
                                <div class="notification__body">
                                    <strong><?= e($notification['title']) ?></strong>
                                    <?php if (!empty($notification['body'])): ?><p><?= e($notification['body']) ?></p><?php endif; ?>
                                    <span><?= e(time_ago($notification['created_at'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">No notifications yet.</p>
                <?php endif; ?>
            </section>

            <section class="panel">
                <div class="panel__head">
                    <h2>Saved vehicles</h2>
                    <a class="section__link" href="/account/favorites">All favourites <?= icon('arrow') ?></a>
                </div>
                <?php if ($favorites): ?>
                    <div class="listing-grid listing-grid--3">
                        <?php foreach ($favorites as $listing): ?>
                            <?php partial('listing-card', ['listing' => $listing]); ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="muted" style="margin:0;">You have not saved any vehicles yet. Use the heart button on a listing to keep it here.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
