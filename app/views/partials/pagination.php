<?php if (($pages ?? 1) > 1): ?>
    <nav class="pagination" aria-label="Pagination">
        <a class="pagination__step <?= $page <= 1 ? 'is-disabled' : '' ?>"
           href="<?= $page <= 1 ? '#' : e(query_with(['page' => $page - 1])) ?>"
           <?= $page <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Previous</a>

        <?php foreach (pagination_links((int) $page, (int) $pages) as $link): ?>
            <?php if ($link === '…'): ?>
                <span class="pagination__ellipsis">…</span>
            <?php else: ?>
                <a class="pagination__page <?= (int) $link === (int) $page ? 'is-current' : '' ?>"
                   href="<?= e(query_with(['page' => $link])) ?>"
                   <?= (int) $link === (int) $page ? 'aria-current="page"' : '' ?>><?= (int) $link ?></a>
            <?php endif; ?>
        <?php endforeach; ?>

        <a class="pagination__step <?= $page >= $pages ? 'is-disabled' : '' ?>"
           href="<?= $page >= $pages ? '#' : e(query_with(['page' => $page + 1])) ?>"
           <?= $page >= $pages ? 'aria-disabled="true" tabindex="-1"' : '' ?>>Next</a>
    </nav>
<?php endif; ?>
