<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db = Database::getInstance();
$items = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name FROM wishlist w
     JOIN products p ON p.id=w.product_id
     LEFT JOIN categories c ON c.id=p.category_id
     WHERE w.user_id=? AND p.status=1 ORDER BY w.created_at DESC",
    [$_SESSION['user_id']]
);
$wishlist_ids = wishlist_ids();
$page_title   = t('my_wishlist');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><i class="fas fa-heart me-2"></i><?= t('my_wishlist') ?></h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item active"><?= t('my_wishlist') ?></li>
        </ol></nav>
    </div>
</div>

<div class="py-5">
    <div class="container-xl">
        <?php if (empty($items)): ?>
        <div class="empty-state">
            <i class="far fa-heart"></i>
            <h4><?= t('wishlist_empty') ?></h4>
            <p><?= t('wishlist_empty_desc') ?></p>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-primary-nova"><?= t('browse_products') ?></a>
        </div>
        <?php else: ?>
        <div class="product-grid">
            <?php foreach ($items as $p): ?>
            <?php include __DIR__ . '/../includes/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
