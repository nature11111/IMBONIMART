<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
$page_title = t('home');
$page_desc  = 'Shop Cosmetics, Electronics & Home Essentials at the best prices in Rwanda.';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

$db = Database::getInstance();

$featured = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name, c.color AS cat_color
     FROM products p LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.featured=1 AND p.status=1 ORDER BY p.created_at DESC LIMIT 8"
);

$new_arrivals = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name FROM products p
     LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.is_new=1 AND p.status=1 ORDER BY p.created_at DESC LIMIT 4"
);

$deal = $db->fetch(
    "SELECT p.*, c.name AS cat_name FROM products p
     LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.sale_price IS NOT NULL AND p.status=1 LIMIT 1"
);

$wishlist_ids = wishlist_ids();
?>

<!-- ===== HERO ===== -->
<section class="hero-section">
    <div class="hero-shape hero-shape-1"></div>
    <div class="hero-shape hero-shape-2"></div>
    <div class="container-xl position-relative">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-badge">
                    <i class="fas fa-fire me-1"></i> <?= t('hero_badge') ?>
                </div>
                <h1 class="hero-title">
                    <?= t('hero_title_1') ?> <span><?= t('hero_title_2') ?></span><br><?= t('hero_title_3') ?>
                </h1>
                <p class="hero-desc"><?= t('hero_desc') ?></p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-hero btn-hero-primary">
                        <i class="fas fa-shopping-bag"></i> <?= t('shop_now') ?>
                    </a>
                    <a href="<?= BASE_URL ?>/pages/shop.php?deals=1" class="btn-hero btn-hero-outline">
                        <i class="fas fa-tag"></i> <?= t('view_deals') ?>
                    </a>
                </div>
                <div class="hero-stats">
                    <div>
                        <div class="hero-stat-num">500+</div>
                        <div class="hero-stat-label"><?= t('stat_products') ?></div>
                    </div>
                    <div>
                        <div class="hero-stat-num">2K+</div>
                        <div class="hero-stat-label"><?= t('stat_customers') ?></div>
                    </div>
                    <div>
                        <div class="hero-stat-num">98%</div>
                        <div class="hero-stat-label"><?= t('stat_satisfaction') ?></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 d-none d-lg-flex justify-content-center">
                <div class="hero-img-wrap">
                    <img src="<?= ASSETS_URL ?>/images/hero-products.png"
                         onerror="this.src='<?= ASSETS_URL ?>/images/placeholder.svg'"
                         alt="Featured Products">
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== CATEGORIES ===== -->
<section class="categories-section">
    <div class="container-xl">
        <div class="section-header">
            <span class="section-tag"><?= t('section_browse') ?></span>
            <h2 class="section-title"><?= t('shop_by_category') ?></h2>
            <p class="section-subtitle"><?= t('shop_by_cat_desc') ?></p>
        </div>
        <div class="row g-3">
            <?php foreach ($_categories as $cat): ?>
            <div class="col-lg-2 col-md-4 col-6">
                <a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $cat['id'] ?>" class="category-card">
                    <div class="cat-icon" style="background:<?= e($cat['color']) ?>20;">
                        <i class="fas <?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>"></i>
                    </div>
                    <div class="cat-name"><?= e($cat['name']) ?></div>
                    <div class="cat-count">
                        <?= $db->fetch("SELECT COUNT(*) AS n FROM products WHERE category_id=? AND status=1", [$cat['id']])['n'] ?> <?= t('items') ?>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===== FEATURED PRODUCTS ===== -->
<section class="products-section">
    <div class="container-xl">
        <div class="section-header">
            <span class="section-tag"><?= t('section_handpicked') ?></span>
            <h2 class="section-title"><?= t('featured_products') ?></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-primary-nova">
                <i class="fas fa-store me-2"></i><?= t('view_all_products') ?>
            </a>
        </div>
    </div>
</section>

<!-- ===== DEAL OF THE DAY ===== -->
<?php if ($deal): ?>
<section class="deals-section">
    <div class="container-xl">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <img src="<?= get_product_image($deal['image']) ?>"
                     alt="<?= e($deal['name']) ?>"
                     class="img-fluid rounded-3"
                     style="max-height:350px;object-fit:cover;width:100%">
            </div>
            <div class="col-lg-7">
                <div class="deal-badge"><i class="fas fa-bolt"></i> <?= t('deal_of_day') ?></div>
                <h2 class="text-white fw-800 mb-3" style="font-size:clamp(1.4rem,3vw,2rem)"><?= e($deal['name']) ?></h2>
                <p class="mb-4" style="color:rgba(255,255,255,.65)"><?= e($deal['short_desc'] ?? '') ?></p>
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span style="font-size:1.8rem;font-weight:800;color:#fff"><?= money($deal['sale_price']) ?></span>
                    <span style="text-decoration:line-through;color:rgba(255,255,255,.4);font-size:1.1rem"><?= money($deal['price']) ?></span>
                    <span style="background:var(--danger);color:#fff;padding:4px 12px;border-radius:999px;font-size:.8rem;font-weight:700">
                        <?= t('save') ?> <?= round((1 - $deal['sale_price']/$deal['price']) * 100) ?>%
                    </span>
                </div>
                <div class="deal-timer" id="dealTimer" data-target="<?= date('Y-m-d', strtotime('+3 days')) ?>T23:59:59"></div>
                <div class="mt-4 d-flex gap-3 flex-wrap">
                    <button class="btn-hero btn-hero-primary" data-add-cart="<?= $deal['id'] ?>">
                        <i class="fas fa-cart-plus"></i> <?= t('add_to_cart') ?>
                    </button>
                    <a href="<?= BASE_URL ?>/pages/checkout.php?buynow=<?= $deal['id'] ?>&qty=1"
                       class="btn-hero" style="background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;box-shadow:0 8px 25px rgba(245,158,11,.35)">
                        <i class="fas fa-bolt"></i> <?= t('buy_now') ?>
                    </a>
                    <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($deal['slug']) ?>" class="btn-hero btn-hero-outline">
                        <?= t('view_details') ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== NEW ARRIVALS ===== -->
<?php if (!empty($new_arrivals)): ?>
<section class="products-section" style="padding-top:32px">
    <div class="container-xl">
        <div class="section-header">
            <span class="section-tag"><?= t('section_just_in') ?></span>
            <h2 class="section-title"><?= t('new_arrivals') ?></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($new_arrivals as $p): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== FEATURES STRIP ===== -->
<section class="py-5" style="background:var(--surface);border-top:1px solid var(--border-light)">
    <div class="container-xl">
        <div class="row g-4 text-center">
            <div class="col-md-3 col-6">
                <i class="fas fa-shipping-fast fa-2x mb-3" style="color:var(--accent)"></i>
                <h6 class="fw-700"><?= t('fast_delivery') ?></h6>
                <p class="text-muted small mb-0"><?= t('fast_delivery_desc') ?></p>
            </div>
            <div class="col-md-3 col-6">
                <i class="fas fa-shield-alt fa-2x mb-3" style="color:var(--success)"></i>
                <h6 class="fw-700"><?= t('secure_payment') ?></h6>
                <p class="text-muted small mb-0"><?= t('secure_payment_desc') ?></p>
            </div>
            <div class="col-md-3 col-6">
                <i class="fas fa-undo fa-2x mb-3" style="color:var(--secondary)"></i>
                <h6 class="fw-700"><?= t('easy_returns') ?></h6>
                <p class="text-muted small mb-0"><?= t('easy_returns_desc') ?></p>
            </div>
            <div class="col-md-3 col-6">
                <i class="fas fa-headset fa-2x mb-3" style="color:var(--gold)"></i>
                <h6 class="fw-700"><?= t('support_247') ?></h6>
                <p class="text-muted small mb-0"><?= t('support_247_desc') ?></p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
