<?php
$admin_title = 'Reports';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>';
require_once __DIR__ . '/includes/header.php';

$db = Database::getInstance();

// Date range
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$summary = $db->fetch(
    "SELECT COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue,
            COALESCE(SUM(CASE WHEN payment_status='paid' THEN total ELSE 0 END),0) AS paid_revenue
     FROM orders WHERE DATE(created_at) BETWEEN ? AND ?",
    [$from, $to]
);
$daily = $db->fetchAll(
    "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total),0) AS revenue
     FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY day",
    [$from, $to]
);
$top_cats = $db->fetchAll(
    "SELECT c.name, SUM(oi.quantity) AS sold, SUM(oi.price*oi.quantity) AS revenue
     FROM order_items oi
     JOIN products p ON p.id=oi.product_id
     LEFT JOIN categories c ON c.id=p.category_id
     JOIN orders o ON o.id=oi.order_id
     WHERE DATE(o.created_at) BETWEEN ? AND ?
     GROUP BY p.category_id ORDER BY revenue DESC LIMIT 5",
    [$from, $to]
);

$daily_labels  = json_encode(array_column($daily,'day'));
$daily_revenue = json_encode(array_map(fn($r) => (float)$r['revenue'], $daily));
$daily_orders  = json_encode(array_map(fn($r) => (int)$r['orders'], $daily));
$cat_labels    = json_encode(array_column($top_cats, 'name'));
$cat_revenue   = json_encode(array_map(fn($r) => (float)$r['revenue'], $top_cats));
?>

<!-- Filters -->
<div class="admin-form-card mb-4">
    <form method="GET" class="d-flex gap-3 align-items-end flex-wrap">
        <div>
            <label class="form-label-sm">From</label>
            <input type="date" name="from" class="form-control-nova" value="<?= e($from) ?>">
        </div>
        <div>
            <label class="form-label-sm">To</label>
            <input type="date" name="to" class="form-control-nova" value="<?= e($to) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Apply</button>
        <?php foreach ([['This Month', date('Y-m-01'), date('Y-m-d')], ['Last Month', date('Y-m-01', strtotime('-1 month')), date('Y-m-t', strtotime('-1 month'))], ['This Year', date('Y-01-01'), date('Y-12-31')]] as [$lbl,$f,$t]): ?>
        <a href="?from=<?= $f ?>&to=<?= $t ?>" class="btn btn-outline-secondary btn-sm"><?= $lbl ?></a>
        <?php endforeach; ?>
    </form>
</div>

<!-- Summary Stats -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
            <div><div class="stat-value"><?= $summary['orders'] ?></div><div class="stat-label">Total Orders</div></div></div>
    </div>
    <div class="col-md-4">
        <div class="stat-card"><div class="stat-icon green"><i class="fas fa-coins"></i></div>
            <div><div class="stat-value"><?= money($summary['revenue']) ?></div><div class="stat-label">Total Revenue</div></div></div>
    </div>
    <div class="col-md-4">
        <div class="stat-card"><div class="stat-icon purple"><i class="fas fa-check-circle"></i></div>
            <div><div class="stat-value"><?= money($summary['paid_revenue']) ?></div><div class="stat-label">Collected Revenue</div></div></div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="admin-table-card">
            <div class="admin-table-header"><span class="admin-table-title">Daily Revenue</span></div>
            <div style="padding:20px"><canvas id="dailyChart" height="300"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="admin-table-card">
            <div class="admin-table-header"><span class="admin-table-title">Revenue by Category</span></div>
            <div style="padding:20px"><canvas id="catChart" style="max-height:280px"></canvas></div>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('dailyChart'), {
    type: 'line',
    data: {
        labels: <?= $daily_labels ?>,
        datasets: [
            { label: 'Revenue', data: <?= $daily_revenue ?>, borderColor:'#16a34a', fill: true, backgroundColor:'rgba(22,163,74,.07)', tension:.4, yAxisID:'y' },
            { label: 'Orders', data: <?= $daily_orders ?>, borderColor:'#059669', borderDash:[4,4], tension:.4, yAxisID:'y1' }
        ]
    },
    options: { responsive:true, scales: { y: { position:'left', ticks:{ callback: v=>'RWF '+v.toLocaleString() } }, y1:{ position:'right', grid:{ drawOnChartArea:false } } } }
});
new Chart(document.getElementById('catChart'), {
    type: 'pie',
    data: { labels: <?= $cat_labels ?>, datasets: [{ data: <?= $cat_revenue ?>, backgroundColor:['#16a34a','#059669','#d97706','#f59e0b','#10b981'] }] },
    options: { responsive:true, plugins:{ legend:{ position:'bottom' } } }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
