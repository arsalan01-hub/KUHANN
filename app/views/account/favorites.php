<div class="container">
    <div class="dash">
        <?php partial('account-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Favourites</h1>
                    <p>Vehicles you saved for later. Favourites are private to your account.</p>
                </div>
                <a class="btn btn-outline btn-sm" href="/search"><?= icon('search') ?> Find more vehicles</a>
            </div>

            <?php if ($items): ?>
                <div class="listing-grid listing-grid--3">
                    <?php foreach ($items as $listing): ?>
                        <?php partial('listing-card', ['listing' => $listing]); ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No saved vehicles yet</h2>
                    <p>Tap the heart on any listing card to add it to your favourites.</p>
                    <a class="btn btn-navy" href="/trucks">Browse trucks</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
