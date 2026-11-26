<?php $body = trim((string) ($body ?? '')); ?>
<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span><?= e($heading) ?></span></nav>
    <div class="page-head">
        <p class="eyebrow"><?= e($eyebrow ?? 'KUHANN') ?></p>
        <h1><?= e($heading) ?></h1>
    </div>

    <div class="panel prose" style="max-width:860px; margin-bottom:56px;">
        <?php if ($body !== ''): ?>
            <?= nl2br(e($body)) ?>
        <?php else: ?>
            <p class="muted">This page has no content yet. Administrators can edit it in the KUHANN administration area under Content.</p>
        <?php endif; ?>
    </div>
</div>
