<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
$page_title = t('about_page_title');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><?= t('about_page_title') ?></h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item active"><?= t('about') ?></li>
        </ol></nav>
    </div>
</div>

<section class="py-5">
    <div class="container-xl">
        <div class="row g-5 align-items-center">
            <div class="col-lg-6">
                <span class="section-tag"><?= t('our_story') ?></span>
                <h2 class="section-title mt-2"><?= t('rwanda_premier') ?></h2>
                <p class="text-muted"><?= t('about_p1') ?></p>
                <p class="text-muted"><?= t('about_p2') ?></p>
                <div class="row g-3 mt-3">
                    <div class="col-4 text-center">
                        <div class="fw-800" style="font-size:2rem;color:var(--primary)">500+</div>
                        <div class="text-muted small"><?= t('stat_products') ?></div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="fw-800" style="font-size:2rem;color:var(--accent)">2,000+</div>
                        <div class="text-muted small"><?= t('stat_customers') ?></div>
                    </div>
                    <div class="col-4 text-center">
                        <div class="fw-800" style="font-size:2rem;color:var(--secondary)">5</div>
                        <div class="text-muted small"><?= t('categories') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div style="background:linear-gradient(135deg,#052e16,#14532d);border-radius:var(--radius-xl);padding:40px;text-align:center">
                    <i class="fas fa-store fa-5x mb-3" style="color:var(--accent)"></i>
                    <h4 class="text-white fw-700"><?= t('about_quality') ?></h4>
                    <p style="color:rgba(255,255,255,.6)"><?= t('about_quality_desc') ?></p>
                </div>
            </div>
        </div>

        <!-- Values -->
        <div class="row g-4 mt-5">
            <?php $values = [
                ['fas fa-handshake','var(--primary)','val_trust','val_trust_desc'],
                ['fas fa-truck','var(--success)','val_delivery','val_delivery_desc'],
                ['fas fa-headset','var(--secondary)','val_support','val_support_desc'],
                ['fas fa-shield-alt','var(--gold)','val_secure','val_secure_desc'],
            ];
            foreach ($values as [$icon, $color, $title_key, $desc_key]): ?>
            <div class="col-md-6 col-lg-3">
                <div class="text-center p-4 bg-white rounded-3 shadow-sm h-100">
                    <i class="<?= $icon ?> fa-2x mb-3" style="color:<?= $color ?>"></i>
                    <h6 class="fw-700"><?= t($title_key) ?></h6>
                    <p class="text-muted small mb-0"><?= t($desc_key) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
