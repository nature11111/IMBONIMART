<?php
$admin_title = 'Customers';
require_once __DIR__ . '/includes/header.php';

$db     = Database::getInstance();
$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$pp     = 15;
$where  = "role='customer'";
$params = [];
if ($search) { $where .= " AND (name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$total     = (int)$db->fetch("SELECT COUNT(*) AS n FROM users WHERE $where", $params)['n'];
$pag       = paginate($total, $page, $pp);
$customers = $db->fetchAll(
    "SELECT u.*, (SELECT COUNT(*) FROM orders WHERE customer_id=u.id) AS order_count,
            (SELECT COALESCE(SUM(total),0) FROM orders WHERE customer_id=u.id AND payment_status='paid') AS total_spent
     FROM users u WHERE $where ORDER BY u.created_at DESC LIMIT {$pag['limit']} OFFSET {$pag['offset']}",
    $params
);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-700">Customers <span class="badge bg-primary"><?= $total ?></span></h5>
</div>

<div class="admin-form-card mb-4">
    <form method="GET" class="d-flex gap-3 align-items-end">
        <div>
            <label class="form-label-sm">Search</label>
            <input type="text" name="q" class="form-control-nova" placeholder="Name or email..." value="<?= e($search) ?>" style="width:250px">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search): ?><a href="<?= BASE_URL ?>/admin/customers.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
    </form>
</div>

<div class="admin-table-card">
    <table class="table table-nova mb-0">
        <thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Orders</th><th>Total Spent</th><th>Joined</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($customers as $c): ?>
            <tr>
                <td class="text-muted small"><?= $c['id'] ?></td>
                <td>
                    <div class="fw-600 small"><?= e($c['name']) ?></div>
                    <div class="text-muted" style="font-size:.75rem"><?= e($c['email']) ?></div>
                </td>
                <td class="small"><?= e($c['phone'] ?? '-') ?></td>
                <td class="fw-600"><?= $c['order_count'] ?></td>
                <td class="fw-700 small"><?= money($c['total_spent']) ?></td>
                <td class="text-muted small"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
                <td><span class="badge-status <?= $c['status'] ? 'badge-delivered' : 'badge-cancelled' ?>"><?= $c['status'] ? 'Active' : 'Blocked' ?></span></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
