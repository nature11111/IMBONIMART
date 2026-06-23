<?php
// Reusable product card — expects $p (product row) and $wishlist_ids in scope
$is_sale       = !empty($p['sale_price']);
$is_new        = !empty($p['is_new']);
$display_price = $is_sale ? $p['sale_price'] : $p['price'];
$discount_pct  = $is_sale ? round((1 - $p['sale_price']/$p['price']) * 100) : 0;
$in_wish       = in_array($p['id'], $wishlist_ids ?? []);
?>
<div class="product-card">
    <div class="product-image">
        <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>">
            <img src="<?= get_product_image($p['image']) ?>"
                 alt="<?= e($p['name']) ?>"
                 loading="lazy">
        </a>
        <!-- Badges -->
        <div class="product-badges">
            <?php if ($is_sale):  ?><span class="badge-sale">-<?= $discount_pct ?>%</span><?php endif; ?>
            <?php if ($is_new):   ?><span class="badge-new"><?= t('new_badge') ?></span><?php endif; ?>
        </div>
        <!-- Actions -->
        <div class="product-actions">
            <button class="action-btn <?= $in_wish ? 'wishlist-active' : '' ?>"
                    data-wishlist="<?= $p['id'] ?>"
                    title="<?= $in_wish ? t('remove_from_wishlist') : t('add_to_wishlist') ?>">
                <i class="<?= $in_wish ? 'fas' : 'far' ?> fa-heart"></i>
            </button>
            <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>"
               class="action-btn" title="<?= t('quick_view') ?>">
                <i class="far fa-eye"></i>
            </a>
        </div>
    </div>
    <div class="product-body">
        <?php if (!empty($p['cat_name'])): ?>
        <span class="product-cat"><?= e($p['cat_name']) ?></span>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>" class="text-decoration-none">
            <h3 class="product-name"><?= e($p['name']) ?></h3>
        </a>
        <div class="product-rating">
            <?= star_rating((float)$p['rating']) ?>
            <span>(<?= (int)$p['review_count'] ?>)</span>
        </div>
        <div class="product-price">
            <span class="price-current"><?= money($display_price) ?></span>
            <?php if ($is_sale): ?>
            <span class="price-original"><?= money($p['price']) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($p['stock'] > 0): ?>
        <div class="card-btn-group">
            <button class="btn-add-cart" data-add-cart="<?= $p['id'] ?>">
                <i class="fas fa-cart-plus"></i> <?= t('add_to_cart') ?>
            </button>
            <a href="<?= BASE_URL ?>/pages/checkout.php?buynow=<?= $p['id'] ?>&qty=1"
               class="btn-card-buynow">
                <i class="fas fa-bolt"></i> <?= t('buy_now') ?>
            </a>
        </div>
        <?php else: ?>
        <button class="btn-add-cart" disabled style="background:#e2e8f0;color:#94a3b8;border-radius:10px">
            <i class="fas fa-ban"></i> <?= t('out_of_stock') ?>
        </button>
        <?php endif; ?>
    </div>
</div>
