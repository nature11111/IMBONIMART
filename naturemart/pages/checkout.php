<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// --- Buy Now: ?buynow=PRODUCT_ID&qty=N sets session, then redirects clean ---
if (isset($_GET['buynow'])) {
    $bn_pid = (int)$_GET['buynow'];
    $bn_qty = max(1, (int)($_GET['qty'] ?? 1));
    if ($bn_pid > 0) {
        $_SESSION['buynow'] = ['product_id' => $bn_pid, 'qty' => $bn_qty];
    }
    redirect(BASE_URL . '/pages/checkout.php');
}

// Cancel buy-now (back link from checkout)
if (isset($_GET['cancel_buynow'])) {
    unset($_SESSION['buynow']);
    redirect(BASE_URL . '/pages/checkout.php');
}

$db        = Database::getInstance();
$is_buynow = !empty($_SESSION['buynow']);

// Build items + totals: buy-now overrides cart completely
if ($is_buynow) {
    $bn  = $_SESSION['buynow'];
    $bnp = $db->fetch(
        "SELECT id,name,image,price,sale_price,stock,slug FROM products WHERE id=? AND status=1",
        [$bn['product_id']]
    );
    if (!$bnp) {
        unset($_SESSION['buynow']);
        redirect(BASE_URL . '/pages/checkout.php');
    }
    $bn_qty   = max(1, min((int)$bn['qty'], (int)$bnp['stock']));
    $bn_price = (float)($bnp['sale_price'] ?? $bnp['price']);
    $bn_sub   = $bn_price * $bn_qty;
    $bn_ship  = ($bn_sub >= FREE_SHIPPING_MIN || $bn_sub === 0.0) ? 0 : SHIPPING_COST;
    $items    = [[
        'id'         => 0,
        'product_id' => $bnp['id'],
        'name'       => $bnp['name'],
        'image'      => $bnp['image'],
        'price'      => $bn_price,
        'stock'      => $bnp['stock'],
        'slug'       => $bnp['slug'],
        'quantity'   => $bn_qty,
    ]];
    $totals = ['subtotal' => $bn_sub, 'shipping' => $bn_ship, 'discount' => 0, 'total' => $bn_sub + $bn_ship, 'count' => 1];
} else {
    $items  = get_cart_items();
    $totals = cart_totals();
}

if (empty($items)) { redirect(BASE_URL . '/pages/cart.php'); }

// --- Guest mode setup ---
if (isset($_GET['guest'])) {
    $_SESSION['guest_checkout'] = true;
    redirect(BASE_URL . '/pages/checkout.php');
}
if (isset($_GET['choice'])) {
    unset($_SESSION['guest_checkout']);
    redirect(BASE_URL . '/pages/checkout.php');
}

$is_guest    = !is_logged_in();
$guest_mode  = $is_guest && !empty($_SESSION['guest_checkout']);
$show_choice = $is_guest && !$guest_mode;
$user        = is_logged_in() ? current_user() : null;

// --- Process order ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    if (!csrf_verify()) { die('Security error.'); }

    $name   = trim($_POST['name']  ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    $method = $_POST['payment']    ?? 'momo';

    if (!$name || !$phone) {
        flash('checkout', 'Please fill all required fields.', 'error');
        redirect(BASE_URL . '/pages/checkout.php');
    }

    $order_num = generate_order_number();
    $order_id  = $db->insert('orders', [
        'customer_id'      => $is_guest ? null : $_SESSION['user_id'],
        'order_number'     => $order_num,
        'subtotal'         => $totals['subtotal'],
        'shipping'         => $totals['shipping'],
        'discount'         => $totals['discount'],
        'total'            => $totals['total'],
        'coupon_code'      => $_SESSION['coupon_code'] ?? null,
        'payment_method'   => $method,
        'shipping_name'    => $name,
        'shipping_phone'   => $phone,
        'shipping_address' => '',
        'shipping_city'    => '',
        'notes'            => '',
    ]);

    foreach ($items as $item) {
        $db->insert('order_items', [
            'order_id'   => $order_id,
            'product_id' => $item['product_id'],
            'name'       => $item['name'],
            'image'      => $item['image'],
            'quantity'   => $item['quantity'],
            'price'      => $item['price'],
        ]);
        $db->update('products',
            ['stock' => max(0, $item['stock'] - $item['quantity'])],
            'id=?', [$item['product_id']]
        );
    }

    // --- Payment record + MoMo Pay initiation ---
    $pay_phone    = trim($_POST['pay_phone'] ?? $phone);
    $momo_ref     = null;
    $momo_waiting = false;

    if ($method === 'momo') {
        $momo_ref = generate_uuid();
        $db->insert('payments', [
            'order_id'       => $order_id,
            'method'         => 'momo',
            'amount'         => $totals['total'],
            'phone'          => $pay_phone,
            'transaction_id' => $momo_ref,
            'status'         => 'pending',
        ]);
        // Attempt USSD push if API credentials are configured
        require_once __DIR__ . '/../includes/MomoPay.php';
        $momoApi = new MomoPay();
        if ($momoApi->isConfigured()) {
            $result       = $momoApi->requestToPay($pay_phone, (float)$totals['total'], $momo_ref, 'NatureMart ' . $order_num);
            $momo_waiting = $result['success'];
        }
    } else {
        $db->insert('payments', [
            'order_id' => $order_id,
            'method'   => $method,
            'amount'   => $totals['total'],
            'phone'    => $pay_phone,
        ]);
    }

    // Clear cart or buy-now session (buy-now must NOT clear the cart)
    if ($is_buynow) {
        unset($_SESSION['buynow']);
    } elseif (!$is_guest) {
        $db->delete('cart', 'user_id=?', [$_SESSION['user_id']]);
    } else {
        unset($_SESSION['cart'], $_SESSION['guest_checkout']);
    }

    if ($is_guest || $is_buynow) {
        $_SESSION['last_order_num'] = $order_num;
    }
    unset($_SESSION['coupon_code'], $_SESSION['coupon_discount']);

    $redirect = BASE_URL . '/pages/order-success.php?order=' . $order_num;
    if ($momo_waiting && $momo_ref) {
        $redirect .= '&momo_waiting=1&momo_ref=' . urlencode($momo_ref);
    }
    redirect($redirect);
}

// ---- Page render ----
$extra_head = '<style>
.choice-card{display:flex;flex-direction:column;align-items:center;text-align:center;padding:28px 20px;border:2px solid var(--border-light,#e2e8f0);border-radius:16px;text-decoration:none;color:inherit;background:#fff;transition:all .25s;height:100%}
.choice-card:hover{border-color:var(--primary,#16a34a);box-shadow:0 8px 24px rgba(22,163,74,.12);transform:translateY(-3px);color:inherit}
.choice-card .choice-icon{width:60px;height:60px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin-bottom:14px}
.choice-card h5{font-weight:700;margin-bottom:6px;font-size:1rem}
.choice-card p{font-size:.82rem;color:#64748b;margin:0}
.choice-card-guest{border-color:#059669}
.choice-card-guest .choice-icon{background:#ecfdf5;color:#059669}
.choice-card-login .choice-icon{background:#f0fdf4;color:#16a34a}
.choice-card-register .choice-icon{background:#fffbeb;color:#d97706}
.guest-tag{display:inline-flex;align-items:center;gap:6px;background:#ecfdf5;color:#059669;font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:999px;margin-bottom:10px}
.buynow-tag{display:inline-flex;align-items:center;gap:6px;background:#fef3c7;color:#b45309;font-size:.75rem;font-weight:600;padding:3px 10px;border-radius:999px;margin-bottom:10px}
.momo-pay-block{background:#fffbeb;border:1px dashed #fde68a;border-radius:10px;padding:14px 16px;margin-top:10px}
.momo-pay-btn{display:flex;align-items:center;justify-content:center;gap:10px;background:linear-gradient(135deg,#ffcb05,#f5a623);color:#1a1a1a;font-weight:700;font-size:.95rem;border:none;border-radius:10px;padding:12px 20px;width:100%;cursor:pointer;transition:all .2s;margin-top:8px}
.momo-pay-btn:hover{background:linear-gradient(135deg,#f5a623,#e08a00);transform:translateY(-1px);box-shadow:0 4px 14px rgba(245,166,35,.4)}
.momo-pay-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;box-shadow:none}
</style>';

$page_title = t('secure_checkout');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><i class="fas fa-lock me-2"></i><?= t('secure_checkout') ?></h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/pages/cart.php"><?= t('my_cart') ?></a></li>
            <li class="breadcrumb-item active"><?= t('secure_checkout') ?></li>
        </ol></nav>
    </div>
</div>

<?php if ($show_choice): ?>
<!-- ===== CHOICE SCREEN ===== -->
<div class="py-5">
    <div class="container" style="max-width:700px">
        <?= show_flash('checkout') ?>
        <h3 class="fw-800 text-center mb-2"><?= t('checkout_how') ?></h3>
        <p class="text-center text-muted mb-5"><?= t('my_cart') ?> — <?= $totals['count'] ?> <?= t('items') ?> &middot; <?= money($totals['total']) ?></p>
        <div class="row g-3">

            <!-- Sign In -->
            <div class="col-md-4">
                <a href="<?= BASE_URL ?>/pages/login.php?next=<?= urlencode('/pages/checkout.php') ?>" class="choice-card choice-card-login">
                    <div class="choice-icon"><i class="fas fa-sign-in-alt"></i></div>
                    <h5><?= t('checkout_login_title') ?></h5>
                    <p><?= t('checkout_login_desc') ?></p>
                </a>
            </div>

            <!-- Register -->
            <div class="col-md-4">
                <a href="<?= BASE_URL ?>/pages/register.php" class="choice-card choice-card-register">
                    <div class="choice-icon"><i class="fas fa-user-plus"></i></div>
                    <h5><?= t('checkout_reg_title') ?></h5>
                    <p><?= t('checkout_reg_desc') ?></p>
                </a>
            </div>

            <!-- Guest -->
            <div class="col-md-4">
                <a href="<?= BASE_URL ?>/pages/checkout.php?guest=1" class="choice-card choice-card-guest">
                    <div class="choice-icon"><i class="fas fa-user-clock"></i></div>
                    <h5><?= t('checkout_guest_title') ?></h5>
                    <p><?= t('checkout_guest_desc') ?></p>
                </a>
            </div>

        </div>
    </div>
</div>

<?php else: ?>
<!-- ===== CHECKOUT FORM ===== -->
<div class="checkout-page">
    <div class="container-xl">
        <?= show_flash('checkout') ?>

        <?php if ($is_buynow): ?>
        <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
            <span class="buynow-tag"><i class="fas fa-bolt"></i> <?= t('buynow_badge') ?></span>
            <a href="<?= BASE_URL ?>/pages/product.php?slug=<?= e($bnp['slug']) ?>" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i><?= t('buynow_back') ?>
            </a>
        </div>
        <?php elseif ($guest_mode): ?>
        <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
            <span class="guest-tag"><i class="fas fa-user-clock"></i> <?= t('guest_badge') ?></span>
            <a href="<?= BASE_URL ?>/pages/checkout.php?choice=1" class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i><?= t('back_to_choice') ?>
            </a>
        </div>
        <?php endif; ?>

        <form method="POST" id="checkoutForm">
            <?= csrf_field() ?>
            <div class="row g-4">

                <!-- LEFT COLUMN -->
                <div class="col-lg-7">

                    <!-- Step 1: Contact Details -->
                    <div class="checkout-card">
                        <div class="checkout-section-title">
                            <span class="step-num">1</span> <?= t('step_contact') ?>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-600"><?= t('full_name') ?></label>
                                <input type="text" name="name" class="form-control"
                                       value="<?= e($_POST['name'] ?? $user['name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-600"><?= t('phone_number') ?></label>
                                <input type="tel" name="phone" id="mainPhone" class="form-control"
                                       value="<?= e($_POST['phone'] ?? $user['phone'] ?? '') ?>"
                                       placeholder="+250..." required>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Payment Method -->
                    <div class="checkout-card">
                        <div class="checkout-section-title">
                            <span class="step-num">2</span> <?= t('step_payment') ?>
                        </div>
                        <div class="d-flex flex-column gap-3">

                            <!-- MTN MoMo Pay -->
                            <div class="payment-method-card selected" data-method="momo">
                                <input type="radio" name="payment" value="momo" checked style="display:none">
                                <div class="pay-badge mtn" style="font-size:.9rem;padding:8px 14px">MTN</div>
                                <div>
                                    <div class="fw-600 small"><?= t('mtn_name') ?></div>
                                    <div class="text-muted" style="font-size:.78rem"><?= t('mtn_desc') ?></div>
                                </div>
                                <i class="fas fa-check-circle ms-auto text-primary"></i>
                            </div>
                            <div class="payment-phone-field" id="phone-field-momo">
                                <label class="form-label small fw-600 mb-1"><?= t('momo_phone_label') ?></label>
                                <input type="tel" name="pay_phone" id="momoPhone" class="form-control form-control-sm"
                                       placeholder="e.g. 0788000000"
                                       value="<?= e($_POST['phone'] ?? $user['phone'] ?? '') ?>">

                                <!-- MTN MoMo Pay block -->
                                <div class="momo-pay-block">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span style="background:#ffcb05;color:#1a1a1a;font-size:.68rem;font-weight:800;padding:2px 8px;border-radius:4px;letter-spacing:.5px">MTN MoMo Pay</span>
                                        <span class="text-muted" style="font-size:.78rem"><?= t('momo_pay_desc') ?></span>
                                    </div>
                                    <button type="button" class="momo-pay-btn" id="momoPayBtn">
                                        <i class="fas fa-mobile-alt fa-lg"></i>
                                        <span><?= t('momo_pay_btn') ?></span>
                                    </button>
                                    <div id="momoPayStatus" class="mt-2 small" style="display:none"></div>
                                </div>

                                <div class="text-muted small mt-2">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <?= t('momo_send_instr', ['amount' => money($totals['total']), 'number' => get_setting('momo_number', WHATSAPP)]) ?>
                                </div>
                            </div>

                            <!-- Airtel Money -->
                            <div class="payment-method-card" data-method="airtel">
                                <input type="radio" name="payment" value="airtel" style="display:none">
                                <div class="pay-badge airtel" style="font-size:.9rem;padding:8px 14px">Airtel</div>
                                <div>
                                    <div class="fw-600 small"><?= t('airtel_name') ?></div>
                                    <div class="text-muted" style="font-size:.78rem"><?= t('airtel_desc') ?></div>
                                </div>
                            </div>
                            <div class="payment-phone-field" id="phone-field-airtel" style="display:none">
                                <input type="tel" name="airtel_phone" class="form-control form-control-sm"
                                       placeholder="Airtel number e.g. 0730000000">
                                <div class="text-muted small mt-1">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <?= t('airtel_send_instr', ['amount' => money($totals['total']), 'number' => get_setting('airtel_number', '+250730000000')]) ?>
                                </div>
                            </div>

                            <!-- Bank Transfer -->
                            <div class="payment-method-card" data-method="bank">
                                <input type="radio" name="payment" value="bank" style="display:none">
                                <i class="fas fa-university fa-lg text-primary"></i>
                                <div>
                                    <div class="fw-600 small"><?= t('bank_name') ?></div>
                                    <div class="text-muted" style="font-size:.78rem"><?= t('bank_desc') ?></div>
                                </div>
                            </div>
                            <div class="payment-phone-field" id="phone-field-bank" style="display:none">
                                <div class="alert alert-info py-2 px-3 small">
                                    <strong><?= t('bank_details_title') ?></strong><br>
                                    <?= t('bank_acct_name') ?><br>
                                    <?= t('bank_acct') ?><br>
                                    <?= t('bank_ref') ?>
                                </div>
                            </div>

                        </div><!-- /gap-3 -->
                    </div>
                </div><!-- /col-lg-7 -->

                <!-- RIGHT: Order Summary -->
                <div class="col-lg-5">
                    <div class="order-summary-card sticky-top" style="top:90px">
                        <h6 class="fw-700 mb-4"><?= t('order_summary') ?></h6>

                        <?php foreach ($items as $item): ?>
                        <div class="d-flex gap-3 align-items-center mb-3">
                            <div style="position:relative">
                                <img src="<?= get_product_image($item['image']) ?>"
                                     style="width:50px;height:50px;border-radius:8px;object-fit:cover">
                                <span style="position:absolute;top:-6px;right:-6px;background:var(--primary);color:#fff;border-radius:50%;width:18px;height:18px;font-size:.65rem;display:flex;align-items:center;justify-content:center"><?= $item['quantity'] ?></span>
                            </div>
                            <div class="flex-1">
                                <div class="small fw-600"><?= e($item['name']) ?></div>
                            </div>
                            <div class="small fw-700"><?= money($item['price'] * $item['quantity']) ?></div>
                        </div>
                        <?php endforeach; ?>

                        <hr>
                        <div class="order-summary-row">
                            <span><?= t('subtotal') ?></span><span><?= money($totals['subtotal']) ?></span>
                        </div>
                        <div class="order-summary-row">
                            <span><?= t('shipping') ?></span>
                            <span><?= $totals['shipping'] == 0
                                ? '<span class="text-success">' . t('free') . '</span>'
                                : money($totals['shipping']) ?></span>
                        </div>
                        <?php if ($totals['discount'] > 0): ?>
                        <div class="order-summary-row text-success">
                            <span><?= t('discount') ?></span><span>-<?= money($totals['discount']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="order-summary-row total">
                            <span><?= t('total') ?></span>
                            <span class="text-primary"><?= money($totals['total']) ?></span>
                        </div>

                        <?php if ($is_buynow): ?>
                        <div class="alert alert-warning py-2 px-3 small mt-2">
                            <i class="fas fa-info-circle me-1"></i><?= t('no_coupon_buynow') ?>
                        </div>
                        <?php endif; ?>

                        <button type="submit" name="place_order" id="placeOrderBtn"
                                class="btn-primary-nova w-100 justify-content-center mt-4"
                                style="display:flex;padding:14px">
                            <i class="fas fa-check-circle me-2"></i>
                            <?= t('place_order') ?> — <?= money($totals['total']) ?>
                        </button>
                        <p class="text-center text-muted small mt-2">
                            <i class="fas fa-lock me-1"></i><?= t('info_safe') ?>
                        </p>
                    </div>
                </div>

            </div><!-- /row -->
        </form>
    </div>
</div>

<script>
// Auto-sync main phone → MoMo phone field (unless user manually changed it)
document.getElementById('mainPhone')?.addEventListener('input', function () {
    const mf = document.getElementById('momoPhone');
    if (mf && !mf.dataset.manuallySet) mf.value = this.value;
});
document.getElementById('momoPhone')?.addEventListener('input', function () {
    this.dataset.manuallySet = '1';
});

// MTN MoMo Pay button: validate phone then submit form
document.getElementById('momoPayBtn')?.addEventListener('click', function () {
    const phone = document.getElementById('momoPhone')?.value.trim();
    if (!phone) {
        alert('<?= addslashes(t('momo_phone_required')) ?>');
        return;
    }
    const status = document.getElementById('momoPayStatus');
    status.style.display = 'block';
    status.innerHTML =
        '<div class="d-flex align-items-center gap-2 text-warning fw-600">' +
        '<div class="spinner-border spinner-border-sm"></div>' +
        '<?= addslashes(t('momo_waiting')) ?>' +
        '</div>';
    this.disabled = true;
    document.getElementById('placeOrderBtn').disabled = true;
    document.getElementById('checkoutForm').submit();
});
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
