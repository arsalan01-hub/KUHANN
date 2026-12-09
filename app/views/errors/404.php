<?php if ($code === 404): ?>
    <div class="container" style="padding:80px 24px; text-align:center;">
        <p class="eyebrow">Error 404</p>
        <h1>This page could not be found</h1>
        <p class="muted">The vehicle may have been sold or removed, or the address is incorrect.</p>
        <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:20px;">
            <a class="btn btn-primary" href="/search">Browse vehicles</a>
            <a class="btn btn-outline" href="/">Back to homepage</a>
        </div>
    </div>
<?php endif; ?>
