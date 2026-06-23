<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$db     = Database::getInstance();
$orders = $db->fetchAll(
    "SELECT * FROM orders WHERE customer_id=? ORDER BY created_at DESC",
    [$_SESSION['user_id']]
);

$view_order = null;
if (isset($_GET['order'])) {
    $view_order = $db->fetch("SELECT * FROM orders WHERE order_number=? AND customer_id=?",
        [$_GET['order'], $_SESSION['user_id']]);
    if ($view_order) {
        $view_order['items'] = $db->fetchAll("SELECT * FROM order_items WHERE order_id=?", [$view_order['id']]);
    }
}

$page_title = t('my_orders');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$status_map = [
    'pending'    => 'badge-pending',
    'processing' => 'badge-processing',
    'shipped'    => 'badge-shipped',
    'delivered'  => 'badge-delivered',
    'cancelled'  => 'badge-cancelled',
];
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><i class="fas fa-box me-2"></i><?= t('my_orders') ?></h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item active"><?= t('my_orders') ?></li>
        </ol></nav>
    </div>
</div>

<div class="py-5">
    <div class="container-xl">
        <?php if ($view_order): ?>
        <div class="mb-3">
            <a href="<?= BASE_URL ?>/pages/orders.php" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-2"></i><?= t('back_to_orders') ?>
            </a>
        </div>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="admin-table-card">
                    <div class="admin-table-header">
                        <span class="admin-table-title"><?= t('col_order') ?><?= e($view_order['order_number']) ?></span>
                        <span class="badge-status <?= $status_map[$view_order['delivery_status']] ?? 'badge-pending' ?>">
                            <?= ucfirst($view_order['delivery_status']) ?>
                        </span>
                    </div>
                    <table class="table table-nova mb-0">
                        <thead><tr><th><?= t('col_product') ?></th><th><?= t('col_qty2') ?></th><th><?= t('col_price') ?></th><th><?= t('col_subtotal') ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($view_order['items'] as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= get_product_image($item['image']) ?>" style="width:40px;height:40px;border-radius:6px;object-fit:cover">
                                        <span><?= e($item['name']) ?></span>
                                    </div>
                                </td>
                                <td><?= $item['quantity'] ?></td>
                                <td><?= money($item['price']) ?></td>
                                <td class="fw-700"><?= money($item['price'] * $item['quantity']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="order-summary-card">
                    <h6 class="fw-700 mb-3"><?= t('order_info') ?></h6>
                    <div class="order-summary-row"><span><?= t('date_label') ?></span><span><?= date('M j, Y', strtotime($view_order['created_at'])) ?></span></div>
                    <div class="order-summary-row"><span><?= t('payment_label') ?></span><span class="text-capitalize"><?= e($view_order['payment_method']) ?></span></div>
                    <div class="order-summary-row"><span><?= t('status_label') ?></span><span class="badge-status <?= $status_map[$view_order['payment_status']] ?? 'badge-pending' ?>"><?= ucfirst($view_order['payment_status']) ?></span></div>
                    <div class="order-summary-row"><span><?= t('subtotal') ?></span><span><?= money($view_order['subtotal']) ?></span></div>
                    <div class="order-summary-row"><span><?= t('shipping') ?></span><span><?= $view_order['shipping'] == 0 ? t('free') : money($view_order['shipping']) ?></span></div>
                    <?php if ($view_order['discount'] > 0): ?>
                    <div class="order-summary-row text-success"><span><?= t('discount') ?></span><span>-<?= money($view_order['discount']) ?></span></div>
                    <?php endif; ?>
                    <div class="order-summary-row total"><span><?= t('total') ?></span><span class="text-primary"><?= money($view_order['total']) ?></span></div>
                    <hr>
                    <div class="small">
                        <strong><?= t('ship_to') ?></strong><br>
                        <?= e($view_order['shipping_name']) ?><br>
                        <?= e($view_order['shipping_address']) ?>, <?= e($view_order['shipping_city']) ?><br>
                        <?= e($view_order['shipping_phone']) ?>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open"></i>
            <h4><?= t('no_orders') ?></h4>
            <p><?= t('no_orders_desc') ?></p>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn-primary-nova"><?= t('start_shopping') ?></a>
        </div>
        <?php else: ?>
        <div class="admin-table-card">
            <div class="admin-table-header">
                <span class="admin-table-title"><?= t('order_history') ?></span>
            </div>
            <table class="table table-nova mb-0">
                <thead><tr><th><?= t('col_order') ?></th><th><?= t('col_date') ?></th><th><?= t('col_total') ?></th><th><?= t('col_payment') ?></th><th><?= t('col_status') ?></th><th><?= t('col_action') ?></th></tr></thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td class="fw-600"><?= e($o['order_number']) ?></td>
                        <td><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                        <td class="fw-700"><?= money($o['total']) ?></td>
                        <td>
                            <span class="badge-status <?= $o['payment_status'] === 'paid' ? 'badge-paid' : 'badge-pending' ?>">
                                <?= ucfirst($o['payment_status']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge-status <?= $status_map[$o['delivery_status']] ?? 'badge-pending' ?>">
                                <?= ucfirst($o['delivery_status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="?order=<?= e($o['order_number']) ?>" class="btn btn-sm btn-outline-primary"><?= t('view_btn') ?></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
