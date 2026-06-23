<?php
$admin_title = 'Products';
require_once __DIR__ . '/includes/header.php';

$db = Database::getInstance();

// Delete
if (isset($_GET['delete']) && csrf_verify()) {
    $db->update('products', ['status' => 0], 'id=?', [(int)$_GET['delete']]);
    flash('admin', 'Product deleted.', 'success');
    redirect(BASE_URL . '/admin/products.php');
}

$search = trim($_GET['q'] ?? '');
$cat_id = (int)($_GET['cat'] ?? 0);
$page   = max(1, (int)($_GET['page'] ?? 1));
$pp     = 15;

$where = ['p.status=1'];
$params = [];
if ($search) { $where[] = 'p.name LIKE ?'; $params[] = "%$search%"; }
if ($cat_id) { $where[] = 'p.category_id=?'; $params[] = $cat_id; }
$ws = implode(' AND ', $where);

$total    = (int)$db->fetch("SELECT COUNT(*) AS n FROM products p WHERE $ws", $params)['n'];
$pag      = paginate($total, $page, $pp);
$products = $db->fetchAll(
    "SELECT p.*, c.name AS cat_name FROM products p LEFT JOIN categories c ON c.id=p.category_id
     WHERE $ws ORDER BY p.created_at DESC LIMIT {$pag['limit']} OFFSET {$pag['offset']}",
    $params
);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h5 class="mb-0 fw-700">Products <span class="badge bg-primary"><?= $total ?></span></h5>
    </div>
    <a href="<?= BASE_URL ?>/admin/add-product.php" class="btn-primary-nova">
        <i class="fas fa-plus me-2"></i>Add Product
    </a>
</div>
<?= show_flash('admin') ?>

<!-- Filters -->
<div class="admin-form-card mb-4">
    <form method="GET" class="d-flex gap-3 flex-wrap align-items-end">
        <div>
            <label class="form-label-sm">Search</label>
            <input type="text" name="q" class="form-control-nova" placeholder="Product name..." value="<?= e($search) ?>" style="width:220px">
        </div>
        <div>
            <label class="form-label-sm">Category</label>
            <select name="cat" class="form-control-nova" style="width:160px">
                <option value="">All Categories</option>
                <?php foreach ($_categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $cat_id == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary">Reset</a>
    </form>
</div>

<div class="admin-table-card">
    <table class="table table-nova mb-0">
        <thead>
            <tr>
                <th>#</th><th>Product</th><th>Category</th><th>Price</th>
                <th>Stock</th><th>Featured</th><th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $p): ?>
            <tr>
                <td class="text-muted small"><?= $p['id'] ?></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= get_product_image($p['image']) ?>" style="width:42px;height:42px;border-radius:6px;object-fit:cover">
                        <div>
                            <div class="fw-600 small"><?= e($p['name']) ?></div>
                            <div class="text-muted" style="font-size:.72rem">
                                <?= star_rating((float)$p['rating']) ?> (<?= $p['review_count'] ?>)
                            </div>
                        </div>
                    </div>
                </td>
                <td class="small"><?= e($p['cat_name'] ?? '-') ?></td>
                <td>
                    <div class="fw-700 small"><?= money($p['sale_price'] ?? $p['price']) ?></div>
                    <?php if ($p['sale_price']): ?>
                    <div class="text-muted" style="text-decoration:line-through;font-size:.72rem"><?= money($p['price']) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="<?= $p['stock'] < 5 ? 'text-danger' : 'text-success' ?> fw-600 small"><?= $p['stock'] ?></span>
                </td>
                <td>
                    <?= $p['featured'] ? '<i class="fas fa-star text-warning"></i>' : '<i class="far fa-star text-muted"></i>' ?>
                </td>
                <td>
                    <div class="d-flex gap-2">
                        <a href="<?= BASE_URL ?>/admin/add-product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="?delete=<?= $p['id'] ?>&csrf_token=<?= csrf_token() ?>"
                           class="btn btn-sm btn-outline-danger"
                           data-confirm="Delete this product?">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pag['pages'] > 1): ?>
    <div class="d-flex justify-content-center p-3">
        <ul class="pagination pagination-nova">
            <?php for ($i = 1; $i <= $pag['pages']; $i++): ?>
            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>"><?= $i ?></a>
            </li>
            <?php endfor; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
