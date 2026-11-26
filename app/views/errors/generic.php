<?php
$code = $code ?? 400;
$message = $message ?? 'The request could not be completed.';
?>
<div class="container" style="padding:72px 24px; text-align:center; max-width:640px;">
    <p class="eyebrow">Error <?= (int) $code ?></p>
    <h1>Request not completed</h1>
    <p class="muted"><?= e($message) ?></p>
    <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:20px;">
        <a class="btn btn-primary" href="/">Back to homepage</a>
        <a class="btn btn-outline" href="/search">Browse vehicles</a>
    </div>
</div>
