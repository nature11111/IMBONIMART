<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tracking.php';
$_categories = get_categories();
$_cart_count = cart_count();
$_wishlist   = wishlist_ids();
$_page_title = $page_title ?? SITE_NAME;
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($page_desc ?? SITE_TAGLINE) ?>">
    <title><?= e($_page_title) ?> — <?= SITE_NAME ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= ASSETS_URL ?>/images/favicon.svg">
    <link rel="shortcut icon" href="<?= ASSETS_URL ?>/images/favicon.svg">
    <meta name="theme-color" content="#16a34a">

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- NatureMart CSS -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
    <style>
    .lang-sw{display:flex;align-items:center;gap:4px;margin-left:12px}
    .lang-sw .lang-btn{color:rgba(255,255,255,.65);text-decoration:none;font-size:.78rem;font-weight:600;padding:2px 7px;border-radius:4px;transition:all .2s}
    .lang-sw .lang-btn:hover,.lang-sw .lang-btn.active{background:var(--primary,#16a34a);color:#fff}
    .lang-sw .lang-sep{color:rgba(255,255,255,.3);font-size:.7rem}
    </style>
    <?= $extra_head ?? '' ?>
</head>
<body>
<!-- Top Bar -->
<div class="topbar">
    <div class="container-xl">
        <div class="topbar-inner">
            <span><i class="fas fa-phone-alt me-1"></i> <?= get_setting('site_phone',WHATSAPP) ?></span>
            <span class="d-none d-md-inline"><i class="fas fa-envelope me-1"></i> <?= get_setting('site_email',ADMIN_EMAIL) ?></span>
            <span class="ms-auto d-flex align-items-center flex-wrap gap-1">
                <a href="https://wa.me/<?= WHATSAPP ?>" target="_blank" class="text-decoration-none me-3">
                    <i class="fab fa-whatsapp me-1"></i><?= t('whatsapp') ?>
                </a>
                <?php if (!is_logged_in()): ?>
                    <a href="<?= BASE_URL ?>/pages/login.php" class="me-2"><?= t('login') ?></a>
                    <a href="<?= BASE_URL ?>/pages/register.php"><?= t('register') ?></a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/pages/orders.php" class="me-2"><?= t('my_orders') ?></a>
                    <a href="<?= BASE_URL ?>/pages/logout.php"><?= t('logout') ?></a>
                <?php endif; ?>
                <!-- Language Switcher -->
                <div class="lang-sw">
                    <a href="<?= lang_switcher_url('en') ?>" class="lang-btn <?= current_lang()==='en'?'active':'' ?>">EN</a>
                    <span class="lang-sep">|</span>
                    <a href="<?= lang_switcher_url('rw') ?>" class="lang-btn <?= current_lang()==='rw'?'active':'' ?>">RW</a>
                </div>
            </span>
        </div>
    </div>
</div>
