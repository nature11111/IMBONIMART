<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$slug = trim($_GET['slug'] ?? '');
if (!$slug) { redirect(BASE_URL . '/pages/shop.php'); }

$db = Database::getInstance();
$product = $db->fetch(
    "SELECT p.*, c.name AS cat_name, c.id AS cat_id
     FROM products p LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.slug=? AND p.status=1",
    [$slug]
);
if (!$product) { http_response_code(404); echo '<h1>Product not found</h1>'; exit; }

$images  = $db->fetchAll("SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order", [$product['id']]);
$reviews = $db->fetchAll(
    "SELECT r.*, u.name AS user_name FROM reviews r JOIN users u ON u.id=r.user_id
     WHERE r.product_id=? AND r.status=1 ORDER BY r.created_at DESC",
    [$product['id']]
);
$related = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id
     WHERE p.category_id=? AND p.id!=? AND p.status=1 LIMIT 4",
    [$product['cat_id'], $product['id']]
);

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    require_login();
    if (csrf_verify()) {
        $rating   = min(5, max(1, (int)$_POST['rating']));
        $comment  = trim($_POST['comment'] ?? '');
        $existing = $db->fetch("SELECT id FROM reviews WHERE user_id=? AND product_id=?", [$_SESSION['user_id'], $product['id']]);
        if (!$existing) {
            $db->insert('reviews', ['user_id'=>$_SESSION['user_id'],'product_id'=>$product['id'],'rating'=>$rating,'comment'=>$comment]);
            $avg = $db->fetch("SELECT AVG(rating) AS avg, COUNT(*) AS cnt FROM reviews WHERE product_id=? AND status=1", [$product['id']]);
            $db->update('products', ['rating'=>round($avg['avg'],2),'review_count'=>$avg['cnt']], 'id=?', [$product['id']]);
            flash('review', 'Review submitted!');
        } else {
            flash('review', 'You already reviewed this product.', 'warning');
        }
    }
    redirect(BASE_URL . '/pages/product.php?slug=' . $slug . '#reviews');
}

$display_price = $product['sale_price'] ?? $product['price'];
$discount_pct  = $product['sale_price'] ? round((1 - $product['sale_price']/$product['price'])*100) : 0;
$wishlist_ids  = wishlist_ids();
$in_wish       = in_array($product['id'], $wishlist_ids);
$page_title    = $product['name'];

$extra_head = '<style>
.btn-buynow{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;border:none;border-radius:var(--radius-md,10px);font-weight:700;font-size:.92rem;cursor:pointer;transition:all .2s;text-decoration:none}
.btn-buynow:hover{background:linear-gradient(135deg,#d97706,#b45309);transform:translateY(-1px);box-shadow:0 4px 14px rgba(245,158,11,.4);color:#fff}
.btn-buynow:disabled{opacity:.5;cursor:not-allowed;transform:none}
</style>';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <nav>
            <ol class="breadcrumb breadcrumb-nova">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/shop.php"><?= t('breadcrumb_shop') ?></a></li>
                <?php if ($product['cat_name']): ?>
                <li class="breadcrumb-item">
                    <a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $product['cat_id'] ?>"><?= e($product['cat_name']) ?></a>
                </li>
                <?php endif; ?>
                <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="product-detail">
    <div class="container-xl">
        <?= show_flash('review') ?>
        <div class="row g-5">
            <!-- Images -->
            <div class="col-lg-5">
                <div class="detail-image-wrap">
                    <div class="main-image">
                        <img id="mainProductImg"
                             src="<?= get_product_image($product['image']) ?>"
                             alt="<?= e($product['name']) ?>">
                    </div>
                    <?php if (!empty($images)): ?>
                    <div class="thumb-list">
                        <div class="thumb-item active" data-img="<?= get_product_image($product['image']) ?>">
                            <img src="<?= get_product_image($product['image']) ?>" alt="">
                        </div>
                        <?php foreach ($images as $img): ?>
                        <div class="thumb-item" data-img="<?= UPLOADS_URL . '/products/' . e($img['image_path']) ?>">
                            <img src="<?= UPLOADS_URL . '/products/' . e($img['image_path']) ?>" alt="">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info -->
            <div class="col-lg-7">
                <?php if ($product['cat_name']): ?>
                <span class="product-cat mb-2 d-block"><?= e($product['cat_name']) ?></span>
                <?php endif; ?>
                <h1 class="detail-name"><?= e($product['name']) ?></h1>

                <div class="detail-rating">
                    <?= star_rating((float)$product['rating']) ?>
                    <span class="fw-600"><?= number_format((float)$product['rating'],1) ?></span>
                    <span class="text-muted small">(<?= (int)$product['review_count'] ?> <?= t('reviews_tab') ?>)</span>
                    <span class="ms-3 small <?= $product['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                        <i class="fas <?= $product['stock'] > 0 ? 'fa-check-circle' : 'fa-times-circle' ?> me-1"></i>
                        <?= $product['stock'] > 0 ? t('in_stock') . ' (' . $product['stock'] . ')' : t('out_of_stock') ?>
                    </span>
                </div>

                <div class="detail-price">
                    <span class="current"><?= money($display_price) ?></span>
                    <?php if ($product['sale_price']): ?>
                    <span class="original"><?= money($product['price']) ?></span>
                    <span class="save-badge"><?= t('save') ?> <?= $discount_pct ?>%</span>
                    <?php endif; ?>
                </div>

                <?php if ($product['short_desc']): ?>
                <p class="text-muted mb-4"><?= e($product['short_desc']) ?></p>
                <?php endif; ?>

                <?php if ($product['stock'] > 0): ?>
                <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
                    <div class="qty-control">
                        <button class="qty-btn qty-minus" data-action="minus"><i class="fas fa-minus"></i></button>
                        <input type="number" class="qty-input" id="detail-qty" value="1" min="1" max="<?= $product['stock'] ?>">
                        <button class="qty-btn qty-plus" data-action="plus"><i class="fas fa-plus"></i></button>
                    </div>
                    <button class="btn-detail-cart primary" data-add-cart="<?= $product['id'] ?>">
                        <i class="fas fa-cart-plus"></i> <?= t('add_to_cart_btn') ?>
                    </button>
                    <!-- Buy Now -->
                    <button class="btn-buynow" id="buyNowBtn" data-product="<?= $product['id'] ?>">
                        <i class="fas fa-bolt"></i> <?= t('buy_now') ?>
                    </button>
                    <button class="btn-detail-cart outline <?= $in_wish ? 'text-danger' : '' ?>"
                            data-wishlist="<?= $product['id'] ?>">
                        <i class="<?= $in_wish ? 'fas' : 'far' ?> fa-heart"></i>
                        <?= $in_wish ? t('wishlisted') : t('wishlist_btn') ?>
                    </button>
                </div>
                <?php else: ?>
                <div class="alert alert-warning d-inline-flex align-items-center gap-2 mb-4">
                    <i class="fas fa-exclamation-triangle"></i> <?= t('out_of_stock_alert') ?>
                </div>
                <?php endif; ?>

                <!-- Meta -->
                <div class="detail-meta">
                    <?php if ($product['sku']): ?>
                    <span><strong>SKU:</strong> <?= e($product['sku']) ?></span>
                    <?php endif; ?>
                    <span>
                        <strong><?= t('category_label') ?></strong>
                        <a href="<?= BASE_URL ?>/pages/shop.php?category=<?= $product['cat_id'] ?>"><?= e($product['cat_name'] ?? 'N/A') ?></a>
                    </span>
                    <div class="d-flex gap-2 align-items-center">
                        <strong class="small"><?= t('share_label') ?></strong>
                        <a href="https://wa.me/?text=<?= urlencode($product['name'] . ' — ' . BASE_URL . '/pages/product.php?slug=' . $slug) ?>"
                           target="_blank" class="btn btn-sm btn-outline-success">
                            <i class="fab fa-whatsapp me-1"></i>WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Payment badges -->
                <div class="d-flex gap-2 flex-wrap mt-3">
                    <span class="pay-badge mtn">MTN MoMo</span>
                    <span class="pay-badge airtel">Airtel Money</span>
                    <span class="pay-badge bank">Bank Transfer</span>
                </div>
            </div>
        </div>

        <!-- ===== TABS ===== -->
        <div class="mt-5" id="reviews">
            <ul class="nav nav-tabs detail-tabs" id="prodTabs">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#desc"><?= t('description_tab') ?></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-reviews"><?= t('reviews_tab') ?> (<?= count($reviews) ?>)</button></li>
            </ul>
            <div class="tab-content pt-4">
                <!-- Description -->
                <div class="tab-pane fade show active" id="desc">
                    <div class="bg-white rounded-3 p-4">
                        <?= nl2br(e($product['description'] ?? t('no_description'))) ?>
                    </div>
                </div>

                <!-- Reviews -->
                <div class="tab-pane fade" id="tab-reviews">
                    <?= show_flash('review') ?>
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="review-author"><?= e($review['user_name']) ?></span>
                                <div><?= star_rating($review['rating']) ?></div>
                            </div>
                            <span class="review-date"><?= date('M j, Y', strtotime($review['created_at'])) ?></span>
                        </div>
                        <?php if ($review['comment']): ?>
                        <p class="mb-0 text-muted small"><?= e($review['comment']) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($reviews)): ?>
                    <p class="text-muted"><?= t('no_reviews') ?></p>
                    <?php endif; ?>

                    <!-- Write Review -->
                    <?php if (is_logged_in()): ?>
                    <div class="bg-white rounded-3 p-4 mt-4">
                        <h6 class="fw-700 mb-3"><?= t('write_review') ?></h6>
                        <form method="POST">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label small fw-600"><?= t('rating_label') ?></label>
                                <div class="d-flex gap-2">
                                    <?php for ($i=1;$i<=5;$i++): ?>
                                    <label class="d-flex align-items-center gap-1" style="cursor:pointer">
                                        <input type="radio" name="rating" value="<?= $i ?>" required>
                                        <span><?= $i ?>★</span>
                                    </label>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-600"><?= t('comment_label') ?></label>
                                <textarea name="comment" class="form-control" rows="3" placeholder="<?= t('comment_ph') ?>"></textarea>
                            </div>
                            <button type="submit" name="submit_review" class="btn btn-primary"><?= t('submit_review') ?></button>
                        </form>
                    </div>
                    <?php else: ?>
                    <p class="mt-3 text-muted small">
                        <a href="<?= BASE_URL ?>/pages/login.php"><?= t('login') ?></a> <?= t('login_to_review') ?>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related)): ?>
        <div class="mt-5">
            <div class="section-header text-start mb-4">
                <h4 class="fw-800"><?= t('related_products') ?></h4>
            </div>
            <div class="product-grid">
                <?php foreach ($related as $p): ?>
                <?php include __DIR__ . '/../includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.getElementById('buyNowBtn')?.addEventListener('click', function() {
    const qty = parseInt(document.getElementById('detail-qty')?.value) || 1;
    window.location.href = '<?= BASE_URL ?>/pages/checkout.php?buynow=<?= $product['id'] ?>&qty=' + qty;
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
