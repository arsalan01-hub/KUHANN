<?php
$flashes = flashes();
if (!$flashes) {
    return;
}
?>
<div class="flash-stack" role="status" aria-live="polite">
    <div class="container">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash__close" data-dismiss aria-label="Dismiss">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
</div>
