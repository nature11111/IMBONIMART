<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$order_num = trim($_GET['order'] ?? '');
$db        = Database::getInstance();

if (is_logged_in()) {
    // Logged-in: verify ownership by customer_id
    $order = $db->fetch(
        "SELECT * FROM orders WHERE order_number=? AND customer_id=?",
        [$order_num, $_SESSION['user_id']]
    );
} else {
    // Guest: verify by session — only the user who just placed the order can see it
    if (($session_num = $_SESSION['last_order_num'] ?? '') && $session_num === $order_num) {
        $order = $db->fetch(
            "SELECT * FROM orders WHERE order_number=? AND customer_id IS NULL",
            [$order_num]
        );
    } else {
        $order = null;
    }
}

if (!$order) { redirect(BASE_URL); }

$items        = $db->fetchAll("SELECT * FROM order_items WHERE order_id=?", [$order['id']]);
$momo_waiting = isset($_GET['momo_waiting']) && $order['payment_method'] === 'momo';
$momo_ref     = $momo_waiting ? trim($_GET['momo_ref'] ?? '') : '';
$page_title   = t('order_placed');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="success-page">
    <div class="container-xl">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        <h2 class="fw-800 mb-2"><?= t('order_placed') ?></h2>
        <p class="text-muted"><?= t('thank_you_order', ['name' => e($order['shipping_name'])]) ?></p>

        <?php if (!is_logged_in()): ?>
        <div class="alert alert-info d-inline-flex align-items-center gap-2 mb-4" style="max-width:520px">
            <i class="fas fa-info-circle fa-lg"></i>
            <span class="small">
                <?= current_lang() === 'rw'
                    ? 'Fungura konti kugirango ukurikire amaguriro yawe yose mu gihe kizaza.'
                    : 'Create an account to track all your orders in one place.' ?>
                <a href="<?= BASE_URL ?>/pages/register.php" class="fw-600 ms-1"><?= t('create_account') ?> →</a>
            </span>
        </div>
        <?php endif; ?>

        <div class="order-info-card">
            <div class="row g-3 text-start">
                <div class="col-md-3 col-6">
                    <div class="text-muted small"><?= t('order_number') ?></div>
                    <div class="fw-700"><?= e($order['order_number']) ?></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-muted small"><?= t('date_label') ?></div>
                    <div class="fw-700"><?= date('M j, Y', strtotime($order['created_at'])) ?></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-muted small"><?= t('total') ?></div>
                    <div class="fw-700 text-primary"><?= money($order['total']) ?></div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="text-muted small"><?= t('payment_label') ?></div>
                    <div class="fw-700 text-capitalize"><?= e($order['payment_method']) ?></div>
                </div>
            </div>
        </div>

        <!-- Payment Instructions -->
        <?php if ($momo_waiting && $momo_ref): ?>
        <!-- MTN MoMo Pay — awaiting customer PIN approval -->
        <div class="order-info-card" id="momoWaitingCard"
             style="background:#fffbeb;border:1px solid #fde68a;max-width:560px;margin-left:auto;margin-right:auto">
            <div class="d-flex align-items-start gap-3 text-start">
                <div style="width:48px;height:48px;border-radius:50%;background:#ffcb05;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                    <i class="fas fa-mobile-alt fa-lg" style="color:#1a1a1a"></i>
                </div>
                <div>
                    <div class="fw-700 mb-1"><?= t('momo_waiting') ?></div>
                    <div class="text-muted small"><?= t('momo_approve_msg') ?></div>
                    <div class="d-flex align-items-center gap-2 mt-3" id="momoSpinner">
                        <div class="spinner-border spinner-border-sm text-warning"></div>
                        <span class="small text-muted"><?= t('momo_checking') ?></span>
                    </div>
                    <div id="momoResult" class="mt-2" style="display:none"></div>
                </div>
            </div>
        </div>
        <script>
        (function () {
            const ref   = <?= json_encode($momo_ref) ?>;
            const order = <?= json_encode($order['order_number']) ?>;
            const base  = <?= json_encode(BASE_URL) ?>;
            let attempts = 0;
            const maxAttempts = 20; // poll up to ~60 s

            function check() {
                fetch(base + '/api/momo_status.php?ref=' + encodeURIComponent(ref) + '&order=' + encodeURIComponent(order))
                    .then(r => r.json())
                    .then(data => {
                        attempts++;
                        if (data.status === 'SUCCESSFUL') {
                            const card = document.getElementById('momoWaitingCard');
                            card.style.background   = '#f0fdf4';
                            card.style.borderColor  = '#86efac';
                            document.getElementById('momoSpinner').style.display = 'none';
                            const res = document.getElementById('momoResult');
                            res.style.display = 'block';
                            res.innerHTML = '<span class="text-success fw-700"><i class="fas fa-check-circle me-1"></i><?= addslashes(t('momo_pay_success')) ?></span>';
                            setTimeout(() => { location.href = base + '/pages/order-success.php?order=' + order; }, 1800);
                        } else if (data.status === 'FAILED' || attempts >= maxAttempts) {
                            document.getElementById('momoSpinner').style.display = 'none';
                            const res = document.getElementById('momoResult');
                            res.style.display = 'block';
                            res.innerHTML =
                                '<p class="text-danger fw-600 small mb-2"><i class="fas fa-times-circle me-1"></i><?= addslashes(t('momo_pay_failed')) ?></p>' +
                                '<a href="' + base + '/pages/checkout.php" class="btn btn-sm btn-outline-danger">' +
                                '<i class="fas fa-redo me-1"></i> <?= addslashes(t('momo_pay_retry')) ?></a>';
                        } else {
                            setTimeout(check, 3000);
                        }
                    })
                    .catch(() => { if (attempts < maxAttempts) setTimeout(check, 4000); });
            }
            setTimeout(check, 3000);
        })();
        </script>
        <?php elseif ($order['payment_method'] === 'momo'): ?>
        <!-- Manual MoMo fallback (API not configured) -->
        <div class="order-info-card" style="background:#fffbeb;border:1px solid #fde68a">
            <h6 class="fw-700 mb-2"><i class="fas fa-mobile-alt me-2 text-warning"></i><?= t('complete_momo') ?></h6>
            <p class="mb-0 small">
                <?= t('momo_instr', [
                    'amount' => money($order['total']),
                    'number' => get_setting('momo_number', WHATSAPP),
                    'ref'    => e($order['order_number']),
                ]) ?>
            </p>
        </div>
        <?php elseif ($order['payment_method'] === 'airtel'): ?>
        <div class="order-info-card" style="background:#fef2f2;border:1px solid #fecaca">
            <h6 class="fw-700 mb-2"><i class="fas fa-mobile-alt me-2 text-danger"></i><?= t('complete_airtel') ?></h6>
            <p class="mb-0 small">
                <?= t('airtel_instr', [
                    'amount' => money($order['total']),
                    'number' => get_setting('airtel_number', '+250730000000'),
                    'ref'    => e($order['order_number']),
                ]) ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Items Ordered -->
        <div class="order-info-card text-start">
            <h6 class="fw-700 mb-3"><?= t('items_ordered') ?></h6>
            <?php foreach ($items as $item): ?>
            <div class="d-flex align-items-center gap-3 mb-3">
                <img src="<?= get_product_image($item['image']) ?>"
                     style="width:50px;height:50px;border-radius:8px;object-fit:cover">
                <div class="flex-1">
                    <div class="fw-600 small"><?= e($item['name']) ?></div>
                    <div class="text-muted small"><?= t('qty_label') ?> <?= $item['quantity'] ?></div>
                </div>
                <div class="fw-700 small"><?= money($item['price'] * $item['quantity']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex gap-3 justify-content-center mt-4 flex-wrap">
            <?php if (is_logged_in()): ?>
            <a href="<?= BASE_URL ?>/pages/orders.php" class="btn-primary-nova">
                <i class="fas fa-box me-2"></i><?= t('track_order') ?>
            </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/pages/shop.php" class="btn btn-outline-secondary">
                <?= t('continue_shopping') ?>
            </a>
            <a href="https://wa.me/<?= WHATSAPP ?>?text=<?= urlencode('Hi! I just placed order ' . $order['order_number'] . ' on NatureMart') ?>"
               target="_blank" class="btn btn-outline-success">
                <i class="fab fa-whatsapp me-2"></i><?= t('whatsapp_us') ?>
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
