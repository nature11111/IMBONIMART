<?php
$admin_title = 'Orders';
require_once __DIR__ . '/includes/header.php';

$db = Database::getInstance();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status']) && csrf_verify()) {
    $oid    = (int)$_POST['order_id'];
    $deliv  = $_POST['delivery_status'] ?? '';
    $pay    = $_POST['payment_status'] ?? '';
    $db->update('orders', ['delivery_status' => $deliv, 'payment_status' => $pay], 'id=?', [$oid]);
    flash('admin', 'Order updated.');
    redirect(BASE_URL . '/admin/orders.php' . ($oid ? "?view=$oid" : ''));
}

// View single order
$view_id = (int)($_GET['view'] ?? 0);
if ($view_id) {
    $order = $db->fetch("SELECT o.*, u.name AS customer_name, u.email AS customer_email FROM orders o LEFT JOIN users u ON u.id=o.customer_id WHERE o.id=?", [$view_id]);
    $order['items'] = $db->fetchAll("SELECT * FROM order_items WHERE order_id=?", [$view_id]);
}

// List orders
$status_filter = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');
$page          = max(1, (int)($_GET['page'] ?? 1));
$pp            = 15;
$where = []; $params = [];
if ($status_filter) { $where[] = "o.delivery_status=?"; $params[] = $status_filter; }
if ($search) { $where[] = "(o.order_number LIKE ? OR u.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$ws = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total  = (int)$db->fetch("SELECT COUNT(*) AS n FROM orders o LEFT JOIN users u ON u.id=o.customer_id $ws", $params)['n'];
$pag    = paginate($total, $page, $pp);
$orders = $db->fetchAll(
    "SELECT o.*, u.name AS customer_name FROM orders o LEFT JOIN users u ON u.id=o.customer_id
     $ws ORDER BY o.created_at DESC LIMIT {$pag['limit']} OFFSET {$pag['offset']}",
    $params
);

$statuses = ['pending','processing','shipped','delivered','cancelled'];
?>

<?= show_flash('admin') ?>

<?php if ($view_id && $order): ?>
<!-- ORDER DETAIL -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left"></i></a>
    <h5 class="mb-0 fw-700">Order #<?= e($order['order_number']) ?></h5>
    <span class="badge-status badge-<?= $order['delivery_status'] ?>"><?= ucfirst($order['delivery_status']) ?></span>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-table-card mb-4">
            <div class="admin-table-header"><span class="admin-table-title">Items</span></div>
            <table class="table table-nova mb-0">
                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
                <tbody>
                    <?php foreach ($order['items'] as $item): ?>
                    <tr>
                        <td>
                            <div class="d-flex gap-2 align-items-center">
                                <img src="<?= get_product_image($item['image']) ?>" style="width:40px;height:40px;border-radius:6px;object-fit:cover">
                                <span class="small"><?= e($item['name']) ?></span>
                            </div>
                        </td>
                        <td><?= money($item['price']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td class="fw-700"><?= money($item['price'] * $item['quantity']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <!-- Status update -->
        <div class="admin-form-card mb-4">
            <h6 class="fw-700 mb-3">Update Status</h6>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $view_id ?>">
                <div class="mb-3">
                    <label class="form-label-sm">Delivery Status</label>
                    <select name="delivery_status" class="form-control-nova">
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $order['delivery_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Payment Status</label>
                    <select name="payment_status" class="form-control-nova">
                        <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $order['payment_status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="update_status" class="btn btn-primary w-100">Update</button>
            </form>
        </div>
        <!-- Order summary -->
        <div class="admin-form-card">
            <h6 class="fw-700 mb-3">Summary</h6>
            <div class="order-summary-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
            <div class="order-summary-row"><span>Shipping</span><span><?= money($order['shipping']) ?></span></div>
            <?php if ($order['discount'] > 0): ?>
            <div class="order-summary-row text-success"><span>Discount</span><span>-<?= money($order['discount']) ?></span></div>
            <?php endif; ?>
            <div class="order-summary-row total"><span>Total</span><span><?= money($order['total']) ?></span></div>
            <hr>
            <div class="small">
                <strong>Ship to:</strong><br>
                <?= e($order['shipping_name']) ?><br>
                <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?><br>
                <?= e($order['shipping_phone']) ?>
            </div>
            <?php if ($order['notes']): ?>
            <hr>
            <div class="small"><strong>Notes:</strong><br><?= e($order['notes']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ORDER LIST -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-700">All Orders <span class="badge bg-primary"><?= $total ?></span></h5>
</div>

<div class="admin-form-card mb-4">
    <form method="GET" class="d-flex gap-3 flex-wrap align-items-end">
        <div>
            <label class="form-label-sm">Search</label>
            <input type="text" name="q" class="form-control-nova" placeholder="Order # or customer..." value="<?= e($search) ?>" style="width:220px">
        </div>
        <div>
            <label class="form-label-sm">Status</label>
            <select name="status" class="form-control-nova" style="width:150px">
                <option value="">All</option>
                <?php foreach ($statuses as $s): ?>
                <option value="<?= $s ?>" <?= $status_filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline-secondary">Reset</a>
    </form>
</div>

<div class="admin-table-card">
    <table class="table table-nova mb-0">
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Delivery</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
                <td class="fw-600"><?= e($o['order_number']) ?></td>
                <td><?= e($o['customer_name'] ?? 'Guest') ?></td>
                <td class="fw-700"><?= money($o['total']) ?></td>
                <td><span class="badge-status badge-<?= $o['payment_status'] ?>"><?= ucfirst($o['payment_status']) ?></span></td>
                <td><span class="badge-status badge-<?= $o['delivery_status'] ?>"><?= ucfirst($o['delivery_status']) ?></span></td>
                <td class="small text-muted"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
                <td><a href="?view=<?= $o['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($pag['pages'] > 1): ?>
    <div class="d-flex justify-content-center p-3">
        <ul class="pagination pagination-nova">
            <?php for ($i = 1; $i <= $pag['pages']; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
