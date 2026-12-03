<div class="container">
    <div class="dash">
        <?php partial('account-nav'); ?>

        <div class="dash-main">
            <div class="dash-head">
                <div>
                    <h1>Saved searches</h1>
                    <p>Run a saved search again to see current listings for the same filters.</p>
                </div>
                <a class="btn btn-outline btn-sm" href="/search"><?= icon('search') ?> New search</a>
            </div>

            <?php if ($items): ?>
                <div class="panel" style="padding:0; overflow:hidden;">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Filters</th>
                                    <th>Saved</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><strong><?= e($item['name']) ?></strong></td>
                                        <td class="muted small">
                                            <?= e($item['params'] ? http_build_query($item['params']) : 'All vehicles') ?>
                                        </td>
                                        <td class="muted small"><?= e(date_short($item['created_at'])) ?></td>
                                        <td>
                                            <div class="table__actions">
                                                <a class="btn btn-navy btn-sm" href="<?= e($item['url']) ?>">Run search</a>
                                                <form method="post" action="/saved-searches/<?= (int) $item['id'] ?>/rename" style="display:flex; gap:4px;">
                                                    <?= csrf_field() ?>
                                                    <input type="text" name="name" value="<?= e($item['name']) ?>" maxlength="120" style="width:140px; padding:6px 8px; font-size:.8rem;">
                                                    <button class="btn btn-outline btn-sm" type="submit">Rename</button>
                                                </form>
                                                <form method="post" action="/saved-searches/<?= (int) $item['id'] ?>/delete" data-confirm="Delete this saved search?">
                                                    <?= csrf_field() ?>
                                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h2>No saved searches</h2>
                    <p>Apply filters on the search page and use “Save this search” to store the combination here.</p>
                    <a class="btn btn-navy" href="/search">Open advanced search</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
