<footer class="site-footer">
    <div class="footer-main">
        <div class="container-xl">
            <div class="row g-5">
                <!-- Brand -->
                <div class="col-lg-3 col-md-6">
                    <h5 class="footer-logo">Nature<span>Mart</span></h5>
                    <p class="footer-tagline"><?= SITE_TAGLINE ?></p>
                    <div class="footer-contact">
                        <div><i class="fas fa-map-marker-alt"></i> <?= get_setting('site_address', 'Kigali, Rwanda') ?></div>
                        <div><i class="fas fa-phone"></i> <?= get_setting('site_phone', WHATSAPP) ?></div>
                        <div><i class="fas fa-envelope"></i> <?= get_setting('site_email', ADMIN_EMAIL) ?></div>
                    </div>
                    <div class="footer-social mt-3">
                        <a href="#" class="social-btn facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="social-btn instagram"><i class="fab fa-instagram"></i></a>
                        <a href="https://wa.me/<?= get_setting('whatsapp', WHATSAPP) ?>" target="_blank" class="social-btn whatsapp"><i class="fab fa-whatsapp"></i></a>
                        <a href="#" class="social-btn twitter"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-title"><?= t('quick_links') ?></h6>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
                        <li><a href="<?= BASE_URL ?>/pages/shop.php"><?= t('shop') ?></a></li>
                        <li><a href="<?= BASE_URL ?>/pages/shop.php?deals=1"><?= t('deals') ?></a></li>
                        <li><a href="<?= BASE_URL ?>/pages/about.php"><?= t('about_us') ?></a></li>
                        <li><a href="<?= BASE_URL ?>/pages/contact.php"><?= t('contact') ?></a></li>
                    </ul>
                </div>

                <!-- Categories -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-title"><?= t('categories') ?></h6>
                    <ul class="footer-links">
                        <?php foreach (array_slice($_categories, 0, 5) as $cat): ?>
                        <li><a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $cat['id'] ?>"><?= e($cat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Support -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h6 class="footer-title"><?= t('support') ?></h6>
                    <ul class="footer-links">
                        <li><a href="#"><?= t('faq') ?></a></li>
                        <li><a href="#"><?= t('shipping_policy') ?></a></li>
                        <li><a href="#"><?= t('returns_refunds') ?></a></li>
                        <li><a href="#"><?= t('privacy_policy') ?></a></li>
                        <li><a href="#"><?= t('terms_service') ?></a></li>
                    </ul>
                </div>

                <!-- Newsletter -->
                <div class="col-lg-3 col-md-6">
                    <h6 class="footer-title"><?= t('newsletter') ?></h6>
                    <p class="text-secondary small"><?= t('newsletter_desc') ?></p>
                    <form class="newsletter-form" id="newsletterForm">
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="<?= t('email_ph') ?>" required>
                            <button class="btn btn-accent" type="submit">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                    </form>
                    <div class="footer-payments mt-4">
                        <p class="small text-secondary mb-2"><?= t('accepted_payments') ?></p>
                        <div class="payment-badges">
                            <span class="pay-badge mtn">MTN MoMo</span>
                            <span class="pay-badge airtel">Airtel</span>
                            <span class="pay-badge bank">Bank</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container-xl">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <p class="mb-0 small">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. <?= t('all_rights') ?></p>
                <p class="mb-0 small text-secondary"><?= t('made_for_rwanda') ?></p>
            </div>
        </div>
    </div>
</footer>

<!-- WhatsApp Float Button -->
<a href="https://wa.me/<?= WHATSAPP ?>" class="whatsapp-float" target="_blank" title="Chat on WhatsApp">
    <i class="fab fa-whatsapp"></i>
</a>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastContainer" style="z-index:1090"></div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- ImboniMart JS -->
<script>
    const BASE_URL = '<?= BASE_URL ?>';
    const CURRENCY = '<?= CURRENCY_SYM ?>';
</script>
<script src="<?= ASSETS_URL ?>/js/main.js"></script>
<?= $extra_scripts ?? '' ?>
</body>
</html>
