<?php
$admin_title   = 'Dashboard';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>';
require_once __DIR__ . '/includes/header.php';

$db = Database::getInstance();

/* ── helpers ── */
function trend_pct(float $cur, float $prev): string {
    if ($prev == 0) return $cur > 0 ? '+100%' : '0%';
    $p = round((($cur - $prev) / $prev) * 100, 1);
    return ($p >= 0 ? '+' : '') . $p . '%';
}
function trend_cls(float $cur, float $prev): string { return $cur >= $prev ? 'up' : 'down'; }

/* ════════════════════════════════════════════
   1. KPI TOTALS  (all-time + month comparison)
   ════════════════════════════════════════════ */
$total_revenue   = (float)$db->fetch("SELECT COALESCE(SUM(total),0) n FROM orders WHERE payment_status='paid'")['n'];
$total_orders    = (int)  $db->fetch("SELECT COUNT(*) n FROM orders")['n'];
$total_customers = (int)  $db->fetch("SELECT COUNT(*) n FROM users WHERE role='customer'")['n'];
$total_products  = (int)  $db->fetch("SELECT COUNT(*) n FROM products WHERE status=1")['n'];
$pending_orders  = (int)  $db->fetch("SELECT COUNT(*) n FROM orders WHERE delivery_status='pending'")['n'];
$low_stock_count = (int)  $db->fetch("SELECT COUNT(*) n FROM products WHERE stock<=5 AND status=1")['n'];

// This month vs last month
$tm_rev  = (float)$db->fetch("SELECT COALESCE(SUM(total),0) n FROM orders WHERE YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW()) AND payment_status='paid'")['n'];
$lm_rev  = (float)$db->fetch("SELECT COALESCE(SUM(total),0) n FROM orders WHERE created_at >= DATE_FORMAT(DATE_SUB(NOW(),INTERVAL 1 MONTH),'%Y-%m-01') AND created_at < DATE_FORMAT(NOW(),'%Y-%m-01') AND payment_status='paid'")['n'];
$tm_ord  = (int)  $db->fetch("SELECT COUNT(*) n FROM orders WHERE YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW())")['n'];
$lm_ord  = (int)  $db->fetch("SELECT COUNT(*) n FROM orders WHERE created_at >= DATE_FORMAT(DATE_SUB(NOW(),INTERVAL 1 MONTH),'%Y-%m-01') AND created_at < DATE_FORMAT(NOW(),'%Y-%m-01')")['n'];
$tm_cust = (int)  $db->fetch("SELECT COUNT(*) n FROM users WHERE role='customer' AND YEAR(created_at)=YEAR(NOW()) AND MONTH(created_at)=MONTH(NOW())")['n'];
$lm_cust = (int)  $db->fetch("SELECT COUNT(*) n FROM users WHERE role='customer' AND created_at >= DATE_FORMAT(DATE_SUB(NOW(),INTERVAL 1 MONTH),'%Y-%m-01') AND created_at < DATE_FORMAT(NOW(),'%Y-%m-01')")['n'];

// Today
$today_rev  = (float)$db->fetch("SELECT COALESCE(SUM(total),0) n FROM orders WHERE DATE(created_at)=CURDATE() AND payment_status='paid'")['n'];
$today_ord  = (int)  $db->fetch("SELECT COUNT(*) n FROM orders WHERE DATE(created_at)=CURDATE()")['n'];
$yesterday_rev = (float)$db->fetch("SELECT COALESCE(SUM(total),0) n FROM orders WHERE DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY) AND payment_status='paid'")['n'];
$yesterday_ord = (int)  $db->fetch("SELECT COUNT(*) n FROM orders WHERE DATE(created_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)")['n'];

// Average order value
$avg_order = (float)$db->fetch("SELECT COALESCE(AVG(total),0) n FROM orders WHERE payment_status='paid'")['n'];

/* ════════════════════════════════════════════
   2. CHART DATA
   ════════════════════════════════════════════ */

// 30-day daily revenue histogram
$daily30 = $db->fetchAll(
    "SELECT DATE(created_at) AS day,
            COALESCE(SUM(total),0) AS revenue,
            COUNT(*) AS orders
     FROM orders
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
     GROUP BY DATE(created_at) ORDER BY day"
);
// Fill in missing days
$d30_map = [];
foreach ($daily30 as $r) $d30_map[$r['day']] = $r;
$d30_labels = $d30_revenue = $d30_orders = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $d30_labels[]  = date('M j', strtotime($d));
    $d30_revenue[] = isset($d30_map[$d]) ? (float)$d30_map[$d]['revenue'] : 0;
    $d30_orders[]  = isset($d30_map[$d]) ? (int)$d30_map[$d]['orders']   : 0;
}

// 6-month overview (bar + line)
$monthly6 = $db->fetchAll(
    "SELECT DATE_FORMAT(created_at,'%b %Y') AS month,
            COALESCE(SUM(total),0) AS revenue, COUNT(*) AS orders
     FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY created_at"
);

// Orders by status (doughnut)
$status_rows = $db->fetchAll("SELECT delivery_status, COUNT(*) n FROM orders GROUP BY delivery_status ORDER BY n DESC");

// Revenue by category (pie)
$cat_rev = $db->fetchAll(
    "SELECT COALESCE(c.name,'Uncategorised') AS name,
            COALESCE(SUM(oi.price*oi.quantity),0) AS revenue
     FROM order_items oi
     JOIN products p ON p.id=oi.product_id
     LEFT JOIN categories c ON c.id=p.category_id
     GROUP BY p.category_id ORDER BY revenue DESC LIMIT 6"
);

// Top 8 products — horizontal bar
$top_prods = $db->fetchAll(
    "SELECT p.name, p.image, SUM(oi.quantity) AS sold, SUM(oi.price*oi.quantity) AS revenue
     FROM order_items oi JOIN products p ON p.id=oi.product_id
     GROUP BY oi.product_id ORDER BY sold DESC LIMIT 8"
);

// Payment methods (doughnut)
$pay_methods = $db->fetchAll(
    "SELECT COALESCE(payment_method,'unknown') AS method, COUNT(*) n FROM orders GROUP BY payment_method"
);

// Customer growth (6 months, line)
$cust_growth = $db->fetchAll(
    "SELECT DATE_FORMAT(created_at,'%b %Y') AS month, COUNT(*) n
     FROM users WHERE role='customer' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY created_at"
);

// Hourly orders distribution
$hourly = $db->fetchAll("SELECT HOUR(created_at) AS hr, COUNT(*) n FROM orders GROUP BY hr ORDER BY hr");
$hourly_map = array_column($hourly, 'n', 'hr');
$hourly_labels = $hourly_data = [];
for ($h = 0; $h < 24; $h++) {
    $hourly_labels[] = sprintf('%02d:00', $h);
    $hourly_data[]   = (int)($hourly_map[$h] ?? 0);
}

// Low stock products
$low_stock_items = $db->fetchAll("SELECT id,name,image,stock FROM products WHERE stock<=5 AND status=1 ORDER BY stock ASC LIMIT 6");

// Recent orders
$recent_orders = $db->fetchAll(
    "SELECT o.*, u.name AS customer_name FROM orders o
     LEFT JOIN users u ON u.id=o.customer_id ORDER BY o.created_at DESC LIMIT 7"
);

/* ── encode for JS ── */
$js = fn($v) => json_encode($v);
$CHART_COLORS = ['#16a34a','#059669','#d97706','#f59e0b','#10b981','#ef4444','#f97316','#d97706'];
?>

<style>
/* ── Dashboard extras ── */
.kpi-card { background:#fff; border-radius:14px; padding:20px 22px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm); display:flex; align-items:flex-start; gap:16px; transition:all .22s; }
.kpi-card:hover { box-shadow:var(--shadow); transform:translateY(-2px); }
.kpi-icon  { width:52px; height:52px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.25rem; color:#fff; flex-shrink:0; }
.kpi-icon.blue   { background:linear-gradient(135deg,#16a34a,#059669); }
.kpi-icon.green  { background:linear-gradient(135deg,#10b981,#059669); }
.kpi-icon.purple { background:linear-gradient(135deg,#d97706,#f59e0b); }
.kpi-icon.orange { background:linear-gradient(135deg,#f59e0b,#ef4444); }
.kpi-icon.cyan   { background:linear-gradient(135deg,#059669,#0ea5e9); }
.kpi-icon.rose   { background:linear-gradient(135deg,#ef4444,#f97316); }
.kpi-value { font-size:1.5rem; font-weight:800; line-height:1; color:var(--text); }
.kpi-label { font-size:.76rem; color:var(--text-muted); margin-top:3px; }
.kpi-trend { display:inline-flex; align-items:center; gap:3px; font-size:.72rem; font-weight:700; padding:2px 8px; border-radius:999px; margin-top:6px; }
.kpi-trend.up   { background:#d1fae5; color:#065f46; }
.kpi-trend.down { background:#fee2e2; color:#991b1b; }
.kpi-spark { margin-top:8px; }

.chart-card { background:#fff; border-radius:14px; border:1px solid var(--border-light); box-shadow:var(--shadow-sm); overflow:hidden; height:100%; }
.chart-card-header { padding:16px 20px 12px; border-bottom:1px solid var(--border-light); display:flex; align-items:center; justify-content:space-between; }
.chart-card-title  { font-weight:700; font-size:.92rem; color:var(--text); display:flex; align-items:center; gap:8px; }
.chart-card-body   { padding:18px 20px; }
.chart-card-body.tight { padding:12px 16px; }

.today-pill { background:linear-gradient(135deg,#f0f7ff,#e8f4fd); border:1px solid #bee3f8; border-radius:10px; padding:14px 18px; }
.today-num  { font-size:1.25rem; font-weight:800; color:var(--primary); }
.today-label{ font-size:.72rem; color:var(--text-muted); }

.progress-bar-custom { height:6px; border-radius:999px; background:var(--border); overflow:hidden; margin-top:4px; }
.progress-bar-fill   { height:100%; border-radius:999px; transition:width .6s ease; }

.stock-row { display:flex; align-items:center; gap:10px; padding:8px 16px; border-bottom:1px solid var(--border-light); }
.stock-row:last-child { border-bottom:none; }
.stock-badge-critical { background:#fee2e2; color:#dc2626; padding:2px 8px; border-radius:999px; font-size:.7rem; font-weight:700; }
.stock-badge-low      { background:#fef3c7; color:#92400e; padding:2px 8px; border-radius:999px; font-size:.7rem; font-weight:700; }

.section-divider { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); padding:8px 0 12px; display:flex; align-items:center; gap:10px; }
.section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
</style>

<?php /* ══════════ PAGE HEADER ══════════ */ ?>
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h5 class="mb-0 fw-800">Dashboard</h5>
        <span class="text-muted small"><?= date('l, F j Y') ?></span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <div class="today-pill text-center px-4">
            <div class="today-num"><?= money($today_rev) ?></div>
            <div class="today-label">Today's Revenue</div>
        </div>
        <div class="today-pill text-center px-4">
            <div class="today-num"><?= $today_ord ?></div>
            <div class="today-label">Today's Orders</div>
        </div>
        <div class="today-pill text-center px-4">
            <div class="today-num"><?= money($avg_order) ?></div>
            <div class="today-label">Avg Order Value</div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 1 — KPI CARDS ══════════ */ ?>
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div class="kpi-icon blue"><i class="fas fa-coins"></i></div>
            <div class="flex-1">
                <div class="kpi-value"><?= money($total_revenue) ?></div>
                <div class="kpi-label">Total Revenue (paid)</div>
                <span class="kpi-trend <?= trend_cls($tm_rev,$lm_rev) ?>">
                    <i class="fas fa-arrow-<?= trend_cls($tm_rev,$lm_rev)==='up'?'up':'down' ?>"></i>
                    <?= trend_pct($tm_rev,$lm_rev) ?> vs last month
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div class="kpi-icon green"><i class="fas fa-shopping-bag"></i></div>
            <div class="flex-1">
                <div class="kpi-value"><?= number_format($total_orders) ?></div>
                <div class="kpi-label">
                    Total Orders
                    <?php if ($pending_orders): ?>
                    <span class="badge bg-danger ms-1" style="font-size:.65rem"><?= $pending_orders ?> pending</span>
                    <?php endif; ?>
                </div>
                <span class="kpi-trend <?= trend_cls($tm_ord,$lm_ord) ?>">
                    <i class="fas fa-arrow-<?= trend_cls($tm_ord,$lm_ord)==='up'?'up':'down' ?>"></i>
                    <?= trend_pct($tm_ord,$lm_ord) ?> vs last month
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div class="kpi-icon purple"><i class="fas fa-users"></i></div>
            <div class="flex-1">
                <div class="kpi-value"><?= number_format($total_customers) ?></div>
                <div class="kpi-label">Customers</div>
                <span class="kpi-trend <?= trend_cls($tm_cust,$lm_cust) ?>">
                    <i class="fas fa-arrow-<?= trend_cls($tm_cust,$lm_cust)==='up'?'up':'down' ?>"></i>
                    +<?= $tm_cust ?> new this month
                </span>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="kpi-card">
            <div class="kpi-icon orange"><i class="fas fa-box"></i></div>
            <div class="flex-1">
                <div class="kpi-value"><?= $total_products ?></div>
                <div class="kpi-label">Active Products</div>
                <?php if ($low_stock_count > 0): ?>
                <span class="kpi-trend down">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?= $low_stock_count ?> low / out of stock
                </span>
                <?php else: ?>
                <span class="kpi-trend up"><i class="fas fa-check"></i> All well stocked</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 2 — 30-DAY HISTOGRAM + STATUS DOUGHNUT ══════════ */ ?>
<div class="section-divider">Revenue &amp; Orders Analysis</div>
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title">
                    <i class="fas fa-chart-bar text-primary"></i>
                    Daily Revenue — Last 30 Days
                </span>
                <span class="text-muted small">Bars = Revenue &nbsp;|&nbsp; Line = Orders</span>
            </div>
            <div class="chart-card-body">
                <canvas id="histogram30" height="260"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-circle-notch text-purple" style="color:#d97706"></i> Orders by Status</span>
            </div>
            <div class="chart-card-body d-flex flex-column align-items-center">
                <canvas id="statusChart" style="max-height:220px"></canvas>
                <div class="mt-3 w-100">
                    <?php
                    $status_colors = ['pending'=>'#f59e0b','processing'=>'#16a34a','shipped'=>'#d97706','delivered'=>'#10b981','cancelled'=>'#ef4444'];
                    $total_status  = array_sum(array_column($status_rows,'n'));
                    foreach ($status_rows as $s):
                        $pct = $total_status > 0 ? round($s['n']/$total_status*100) : 0;
                        $clr = $status_colors[$s['delivery_status']] ?? '#94a3b8';
                    ?>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small" style="color:<?= $clr ?>;font-weight:600"><?= ucfirst($s['delivery_status']) ?></span>
                        <span class="small fw-700"><?= $s['n'] ?> <span class="text-muted fw-400">(<?= $pct ?>%)</span></span>
                    </div>
                    <div class="progress-bar-custom mb-2">
                        <div class="progress-bar-fill" style="width:<?= $pct ?>%;background:<?= $clr ?>"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 3 — 6-MONTH OVERVIEW + CATEGORY PIE ══════════ */ ?>
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-chart-area text-primary"></i> 6-Month Revenue Overview</span>
            </div>
            <div class="chart-card-body">
                <canvas id="monthlySalesChart" height="240"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-tags" style="color:#f59e0b"></i> Revenue by Category</span>
            </div>
            <div class="chart-card-body d-flex justify-content-center">
                <canvas id="catPieChart" style="max-height:260px"></canvas>
            </div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 4 — TOP PRODUCTS BAR + PAYMENT METHODS ══════════ */ ?>
<div class="section-divider">Product &amp; Payment Analytics</div>
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-trophy" style="color:#f59e0b"></i> Top Products by Units Sold</span>
            </div>
            <div class="chart-card-body">
                <canvas id="topProdsChart" height="260"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-mobile-alt text-success"></i> Payment Methods</span>
            </div>
            <div class="chart-card-body d-flex flex-column align-items-center">
                <canvas id="payMethodChart" style="max-height:200px"></canvas>
                <div class="mt-3 w-100">
                    <?php
                    $pay_total = array_sum(array_column($pay_methods,'n'));
                    $pay_colors= ['momo'=>'#ffcb00','airtel'=>'#e60012','bank'=>'#16a34a','unknown'=>'#94a3b8'];
                    $pay_labels_txt = ['momo'=>'MTN MoMo','airtel'=>'Airtel Money','bank'=>'Bank Transfer','unknown'=>'Other'];
                    foreach ($pay_methods as $pm):
                        $pct = $pay_total > 0 ? round($pm['n']/$pay_total*100) : 0;
                        $clr = $pay_colors[$pm['method']] ?? '#94a3b8';
                        $lbl = $pay_labels_txt[$pm['method']] ?? ucfirst($pm['method']);
                    ?>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="small fw-600" style="color:<?= $clr ?>"><?= e($lbl) ?></span>
                        <span class="small fw-700"><?= $pm['n'] ?> <span class="text-muted fw-400">(<?= $pct ?>%)</span></span>
                    </div>
                    <div class="progress-bar-custom mb-2">
                        <div class="progress-bar-fill" style="width:<?= $pct ?>%;background:<?= $clr ?>"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 5 — CUSTOMER GROWTH + HOURLY HEATMAP ══════════ */ ?>
<div class="section-divider">Customer &amp; Traffic Analytics</div>
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-user-plus text-purple" style="color:#d97706"></i> New Customer Growth</span>
                <span class="text-muted small">Last 6 months</span>
            </div>
            <div class="chart-card-body">
                <canvas id="custGrowthChart" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-clock text-accent" style="color:#059669"></i> Orders by Hour of Day</span>
                <span class="text-muted small">Peak activity</span>
            </div>
            <div class="chart-card-body">
                <canvas id="hourlyChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<?php /* ══════════ ROW 6 — RECENT ORDERS + LOW STOCK ══════════ */ ?>
<div class="section-divider">Live Data</div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-receipt text-primary"></i> Recent Orders</span>
                <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <table class="table table-nova mb-0">
                <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($recent_orders as $o): ?>
                    <tr>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/orders.php?view=<?= $o['id'] ?>" class="fw-600 text-primary"><?= e($o['order_number']) ?></a>
                            <div class="text-muted" style="font-size:.72rem"><?= date('M j, g:ia', strtotime($o['created_at'])) ?></div>
                        </td>
                        <td class="small"><?= e($o['customer_name'] ?? 'Guest') ?></td>
                        <td class="fw-700 small"><?= money($o['total']) ?></td>
                        <td><span class="badge-status badge-<?= $o['payment_status'] ?>"><?= ucfirst($o['payment_status']) ?></span></td>
                        <td><span class="badge-status badge-<?= $o['delivery_status'] ?>"><?= ucfirst($o['delivery_status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recent_orders)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No orders yet</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-lg-5">
        <!-- Low Stock Alert -->
        <div class="chart-card mb-3">
            <div class="chart-card-header">
                <span class="chart-card-title">
                    <i class="fas fa-exclamation-triangle text-warning"></i> Stock Alert
                    <?php if ($low_stock_count): ?>
                    <span class="badge bg-danger" style="font-size:.65rem"><?= $low_stock_count ?></span>
                    <?php endif; ?>
                </span>
                <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-sm btn-outline-secondary">Manage</a>
            </div>
            <?php if (empty($low_stock_items)): ?>
            <div class="text-center text-success py-4 small"><i class="fas fa-check-circle fa-2x mb-2 d-block"></i>All products well stocked</div>
            <?php else: ?>
            <?php foreach ($low_stock_items as $s): ?>
            <div class="stock-row">
                <img src="<?= get_product_image($s['image']) ?>" style="width:36px;height:36px;border-radius:6px;object-fit:cover;flex-shrink:0">
                <div class="flex-1 small">
                    <div class="fw-600"><?= e($s['name']) ?></div>
                </div>
                <span class="<?= $s['stock']==0?'stock-badge-critical':'stock-badge-low' ?>">
                    <?= $s['stock']==0 ? 'Out of stock' : $s['stock'].' left' ?>
                </span>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- This Month snapshot -->
        <div class="chart-card">
            <div class="chart-card-header">
                <span class="chart-card-title"><i class="fas fa-calendar-alt text-primary"></i> This Month</span>
                <span class="text-muted small"><?= date('F Y') ?></span>
            </div>
            <div class="chart-card-body tight">
                <div class="row g-2">
                    <?php foreach ([
                        ['Revenue',  money($tm_rev),  trend_pct($tm_rev,$lm_rev),   trend_cls($tm_rev,$lm_rev),   '#16a34a'],
                        ['Orders',   $tm_ord,         trend_pct($tm_ord,$lm_ord),   trend_cls($tm_ord,$lm_ord),   '#10b981'],
                        ['New Cust', $tm_cust,        trend_pct($tm_cust,$lm_cust), trend_cls($tm_cust,$lm_cust), '#d97706'],
                        ['Avg Order',money($avg_order),'All time','up','#f59e0b'],
                    ] as [$lbl,$val,$trd,$cls,$clr]): ?>
                    <div class="col-6">
                        <div style="background:<?= $clr ?>10;border:1px solid <?= $clr ?>30;border-radius:10px;padding:12px">
                            <div style="font-size:1.1rem;font-weight:800;color:<?= $clr ?>"><?= $val ?></div>
                            <div style="font-size:.72rem;color:var(--text-muted)"><?= $lbl ?></div>
                            <div class="kpi-trend <?= $cls ?>" style="font-size:.65rem;padding:1px 6px;margin-top:4px"><?= $trd ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
/* ═══════════════════════════════════════
   JAVASCRIPT — ALL CHARTS
   ═══════════════════════════════════════ */
$COLORS = json_encode($CHART_COLORS);

// Pre-encode all datasets
$d30_lbl = $js($d30_labels);
$d30_rev = $js($d30_revenue);
$d30_ord = $js($d30_orders);

$m6_lbl  = $js(array_column($monthly6,'month'));
$m6_rev  = $js(array_map(fn($r)=>(float)$r['revenue'],$monthly6));
$m6_ord  = $js(array_map(fn($r)=>(int)$r['orders'],  $monthly6));

$st_lbl  = $js(array_map(fn($r)=>ucfirst($r['delivery_status']),$status_rows));
$st_dat  = $js(array_column($status_rows,'n'));

$cat_lbl = $js(array_column($cat_rev,'name'));
$cat_dat = $js(array_map(fn($r)=>(float)$r['revenue'],$cat_rev));

$tp_lbl  = $js(array_map(fn($p)=>mb_strimwidth($p['name'],0,28,'…'),$top_prods));
$tp_sold = $js(array_map(fn($p)=>(int)$p['sold'],$top_prods));
$tp_rev  = $js(array_map(fn($p)=>(float)$p['revenue'],$top_prods));

$pm_lbl  = $js(array_map(fn($r)=>($pay_labels_txt[$r['method']]??ucfirst($r['method'])),$pay_methods));
$pm_dat  = $js(array_column($pay_methods,'n'));

$cg_lbl  = $js(array_column($cust_growth,'month'));
$cg_dat  = $js(array_column($cust_growth,'n'));

$hr_lbl  = $js($hourly_labels);
$hr_dat  = $js($hourly_data);
?>

<script>
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.font.size   = 12;

const COLORS = <?= $COLORS ?>;

/* ── 1. 30-Day Daily Histogram ── */
new Chart(document.getElementById('histogram30'), {
    type: 'bar',
    data: {
        labels: <?= $d30_lbl ?>,
        datasets: [
            {
                label: 'Revenue (RWF)',
                data: <?= $d30_rev ?>,
                backgroundColor: ctx => {
                    const g = ctx.chart.ctx.createLinearGradient(0,0,0,300);
                    g.addColorStop(0,'rgba(22,163,74,.85)');
                    g.addColorStop(1,'rgba(5,150,105,.3)');
                    return g;
                },
                borderRadius: 5,
                borderSkipped: false,
                yAxisID: 'y'
            },
            {
                label: 'Orders',
                data: <?= $d30_ord ?>,
                type: 'line',
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245,158,11,.08)',
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: '#f59e0b',
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { position: 'top' },
            tooltip: {
                callbacks: {
                    label: ctx => ctx.datasetIndex === 0
                        ? ' RWF ' + ctx.parsed.y.toLocaleString()
                        : ' ' + ctx.parsed.y + ' orders'
                }
            }
        },
        scales: {
            x:  { grid: { display: false }, ticks: { maxTicksLimit: 10 } },
            y:  { position: 'left',  grid: { color: '#f1f5f9' }, ticks: { callback: v => 'RWF '+(v/1000)+'k' } },
            y1: { position: 'right', grid: { drawOnChartArea: false }, ticks: { stepSize: 1 } }
        }
    }
});

/* ── 2. Orders by Status Doughnut ── */
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $st_lbl ?>,
        datasets: [{ data: <?= $st_dat ?>, backgroundColor: ['#f59e0b','#16a34a','#d97706','#10b981','#ef4444'], borderWidth: 2, borderColor: '#fff', hoverOffset: 8 }]
    },
    options: {
        responsive: true,
        cutout: '68%',
        plugins: { legend: { display: false } }
    }
});

/* ── 3. 6-Month Revenue Bar + Line ── */
new Chart(document.getElementById('monthlySalesChart'), {
    type: 'bar',
    data: {
        labels: <?= $m6_lbl ?>,
        datasets: [
            {
                label: 'Revenue',
                data: <?= $m6_rev ?>,
                backgroundColor: 'rgba(22,163,74,.7)',
                borderRadius: 6,
                yAxisID: 'y'
            },
            {
                label: 'Orders',
                data: <?= $m6_ord ?>,
                type: 'line',
                borderColor: '#059669',
                backgroundColor: 'rgba(5,150,105,.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#059669',
                yAxisID: 'y1'
            }
        ]
    },
    options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'top' } },
        scales: {
            x:  { grid: { display: false } },
            y:  { position: 'left',  ticks: { callback: v => 'RWF '+(v/1000)+'k' } },
            y1: { position: 'right', grid: { drawOnChartArea: false } }
        }
    }
});

/* ── 4. Revenue by Category Pie ── */
new Chart(document.getElementById('catPieChart'), {
    type: 'pie',
    data: {
        labels: <?= $cat_lbl ?>,
        datasets: [{ data: <?= $cat_dat ?>, backgroundColor: COLORS, borderWidth: 2, borderColor: '#fff', hoverOffset: 8 }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom', labels: { padding: 14, boxWidth: 12 } },
            tooltip: { callbacks: { label: ctx => ' RWF ' + ctx.parsed.toLocaleString() } }
        }
    }
});

/* ── 5. Top Products Horizontal Bar ── */
new Chart(document.getElementById('topProdsChart'), {
    type: 'bar',
    data: {
        labels: <?= $tp_lbl ?>,
        datasets: [
            {
                label: 'Units Sold',
                data: <?= $tp_sold ?>,
                backgroundColor: COLORS.slice(0,8).map(c => c + 'cc'),
                borderRadius: 5,
                borderSkipped: false
            }
        ]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.x + ' units sold' } }
        },
        scales: {
            x: { grid: { color: '#f1f5f9' } },
            y: { grid: { display: false } }
        }
    }
});

/* ── 6. Payment Methods Doughnut ── */
new Chart(document.getElementById('payMethodChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $pm_lbl ?>,
        datasets: [{ data: <?= $pm_dat ?>, backgroundColor: ['#ffcb00','#e60012','#16a34a','#94a3b8'], borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }]
    },
    options: {
        responsive: true,
        cutout: '62%',
        plugins: { legend: { display: false } }
    }
});

/* ── 7. Customer Growth Line ── */
new Chart(document.getElementById('custGrowthChart'), {
    type: 'line',
    data: {
        labels: <?= $cg_lbl ?>,
        datasets: [{
            label: 'New Customers',
            data: <?= $cg_dat ?>,
            borderColor: '#d97706',
            backgroundColor: ctx => {
                const g = ctx.chart.ctx.createLinearGradient(0,0,0,200);
                g.addColorStop(0,'rgba(124,58,237,.35)');
                g.addColorStop(1,'rgba(124,58,237,.01)');
                return g;
            },
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#d97706',
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { grid: { display: false } },
            y: { grid: { color: '#f1f5f9' }, ticks: { stepSize: 1 } }
        }
    }
});

/* ── 8. Hourly Orders Histogram ── */
new Chart(document.getElementById('hourlyChart'), {
    type: 'bar',
    data: {
        labels: <?= $hr_lbl ?>,
        datasets: [{
            label: 'Orders',
            data: <?= $hr_dat ?>,
            backgroundColor: ctx => {
                const v = ctx.parsed.y;
                const max = Math.max(...<?= $hr_dat ?>);
                const alpha = max > 0 ? 0.3 + (v / max) * 0.7 : 0.3;
                return `rgba(6,182,212,${alpha.toFixed(2)})`;
            },
            borderRadius: 4,
            borderSkipped: false
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ' ' + ctx.parsed.y + ' orders' } }
        },
        scales: {
            x: { grid: { display: false }, ticks: { maxRotation: 0, maxTicksLimit: 12 } },
            y: { grid: { color: '#f1f5f9' }, ticks: { stepSize: 1 } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
