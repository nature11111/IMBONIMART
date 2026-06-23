<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$items      = get_cart_items();
$totals     = cart_totals();
$page_title = t('my_cart');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><i class="fas fa-shopping-cart me-2"></i><?= t('my_cart') ?>
            <span class="badge bg-primary ms-2" style="font-size:.7em"><?= $totals['count'] ?></span>
        </h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item active"><?= t('my_cart') ?></li>
        </ol></nav>
    </div>
</div>

<div class="cart-page">
    <div class="container-xl">
        <?= show_flash('cart') ?>
        <?php if (empty($items)): ?>
        <div class="empty-state">
            <i class="fas fa-shopping-cart"></i>
            <h4><?= t('cart_empty') ?></h4>
            <p><?= t('cart_empty_desc') ?></p>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-primary-nova">
                <i class="fas fa-store me-2"></i><?= t('start_shopping') ?>
            </a>
        </div>
        <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="cart-table-wrap">
                    <table class="table cart-table mb-0">
                        <thead>
                            <tr>
                                <th><?= t('col_product') ?></th>
                                <th><?= t('col_price') ?></th>
                                <th><?= t('col_qty') ?></th>
                                <th><?= t('col_subtotal') ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                            <tr id="cart-row-<?= $item['id'] ?>">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="<?= get_product_image($item['image']) ?>" class="cart-item-img" alt="<?= e($item['name']) ?>">
                                        <div>
                                            <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($item['slug']) ?>" class="cart-item-name"><?= e($item['name']) ?></a>
                                            <?php if ($item['stock'] < 5): ?>
                                            <div class="text-warning small"><i class="fas fa-exclamation-triangle me-1"></i><?= t('only_left', ['n' => $item['stock']]) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="fw-600"><?= money($item['price']) ?></td>
                                <td>
                                    <div class="cart-qty" data-cart-id="<?= $item['id'] ?>">
                                        <button class="qty-btn qty-minus"><i class="fas fa-minus"></i></button>
                                        <input type="number" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock'] ?>">
                                        <button class="qty-btn qty-plus"><i class="fas fa-plus"></i></button>
                                    </div>
                                </td>
                                <td class="fw-700"><?= money($item['price'] * $item['quantity']) ?></td>
                                <td>
                                    <button class="cart-item-remove" data-remove-cart="<?= $item['id'] ?>" title="Remove">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-arrow-left me-2"></i><?= t('continue_shopping') ?>
                    </a>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="order-summary-card">
                    <h6 class="fw-700 mb-4"><?= t('order_summary') ?></h6>

                    <div class="order-summary-row">
                        <span><?= t('subtotal') ?></span>
                        <span data-cart-subtotal><?= money($totals['subtotal']) ?></span>
                    </div>
                    <div class="order-summary-row">
                        <span><?= t('shipping') ?></span>
                        <span data-cart-shipping><?= $totals['shipping'] == 0 ? t('free') : money($totals['shipping']) ?></span>
                    </div>
                    <?php if ($totals['discount'] > 0): ?>
                    <div class="order-summary-row text-success" id="coupon-discount-row">
                        <span><?= t('discount') ?></span>
                        <span data-cart-discount>-<?= money($totals['discount']) ?></span>
                    </div>
                    <?php else: ?>
                    <div class="order-summary-row d-none" id="coupon-discount-row">
                        <span class="text-success"><?= t('discount') ?></span>
                        <span class="text-success" data-cart-discount>RWF 0</span>
                    </div>
                    <?php endif; ?>
                    <div class="order-summary-row total">
                        <span><?= t('total') ?></span>
                        <span data-cart-total><?= money($totals['total']) ?></span>
                    </div>

                    <?php if ($totals['subtotal'] < FREE_SHIPPING_MIN && $totals['shipping'] > 0): ?>
                    <div class="alert alert-info py-2 px-3 small mt-2">
                        <i class="fas fa-truck me-1"></i>
                        <?= t('free_ship_more', ['amount' => money(FREE_SHIPPING_MIN - $totals['subtotal'])]) ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-success py-2 px-3 small mt-2">
                        <i class="fas fa-check-circle me-1"></i><?= t('free_ship_qualify') ?>
                    </div>
                    <?php endif; ?>

                    <form class="coupon-form mt-3" id="couponForm">
                        <input type="text" name="coupon" placeholder="<?= t('coupon_ph') ?>" value="<?= e($_SESSION['coupon_code'] ?? '') ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm"><?= t('apply') ?></button>
                    </form>

                    <a href="<?= BASE_URL ?>/pages/checkout.php" class="btn-primary-nova w-100 justify-content-center mt-4" style="display:flex">
                        <i class="fas fa-lock me-2"></i><?= t('proceed_checkout') ?>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
