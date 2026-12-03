<?php
$footerCategories = [];
foreach (nav_categories() as $group) {
    foreach ($group as $category) {
        $footerCategories[] = $category;
        if (count($footerCategories) >= 6) {
            break 2;
        }
    }
}
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand--footer" href="/">
                <span class="brand__mark">K</span>
                <span class="brand__text"><strong>KUHANN</strong><small>Heavy vehicle marketplace</small></span>
            </a>
            <p><?= e(setting('footer.about', 'KUHANN is an independent marketplace where verified dealers, companies and private sellers publish heavy vehicles, trucks and trailers for professional buyers.')) ?></p>
            <ul class="footer-contact">
                <?php if (setting('contact.email')): ?>
                    <li><?= icon('mail') ?><a href="mailto:<?= e(setting('contact.email')) ?>"><?= e(setting('contact.email')) ?></a></li>
                <?php endif; ?>
                <?php if (setting('contact.phone')): ?>
                    <li><?= icon('phone') ?><span><?= e(setting('contact.phone')) ?></span></li>
                <?php endif; ?>
                <?php if (setting('contact.address')): ?>
                    <li><?= icon('pin') ?><span><?= e(setting('contact.address')) ?></span></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Browse</h4>
            <ul>
                <li><a href="/trucks">Trucks</a></li>
                <li><a href="/trailers">Trailers</a></li>
                <li><a href="/commercial-vehicles">Commercial vehicles</a></li>
                <?php foreach ($footerCategories as $category): ?>
                    <li><a href="/category/<?= e($category['slug']) ?>"><?= e($category['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Marketplace</h4>
            <ul>
                <li><a href="<?= e(sell_url()) ?>">Sell your vehicle</a></li>
                <li><a href="/sellers">Seller directory</a></li>
                <li><a href="/compare">Compare vehicles</a></li>
                <li><a href="/account/saved-searches">Saved searches</a></li>
                <li><a href="/register">Create an account</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Company</h4>
            <ul>
                <li><a href="/about">About KUHANN</a></li>
                <li><a href="/contact">Contact us</a></li>
                <li><a href="/privacy-policy">Privacy policy</a></li>
                <li><a href="/terms">Terms and conditions</a></li>
                <li><a href="/sitemap.xml">Sitemap</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom__inner">
            <span>&copy; <?= date('Y') ?> KUHANN. All rights reserved.</span>
            <span>Every listing on KUHANN is created inside KUHANN by a registered seller.</span>
        </div>
    </div>
</footer>
