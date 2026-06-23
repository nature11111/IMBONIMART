<?php
$admin_title = 'Categories';
require_once __DIR__ . '/includes/header.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $name  = trim($_POST['name'] ?? '');
    $icon  = trim($_POST['icon'] ?? 'fa-tag');
    $color = trim($_POST['color'] ?? '#16a34a');
    $edit  = (int)($_POST['edit_id'] ?? 0);
    if ($name) {
        if ($edit) {
            $db->update('categories', ['name'=>$name,'icon'=>$icon,'color'=>$color], 'id=?', [$edit]);
            flash('admin', 'Category updated.');
        } else {
            $db->insert('categories', ['name'=>$name,'slug'=>slug($name),'icon'=>$icon,'color'=>$color]);
            flash('admin', 'Category added.');
        }
        redirect(BASE_URL . '/admin/categories.php');
    }
}
if (isset($_GET['delete']) && csrf_verify()) {
    $db->update('categories', ['status'=>0], 'id=?', [(int)$_GET['delete']]);
    flash('admin', 'Category removed.');
    redirect(BASE_URL . '/admin/categories.php');
}
$categories = $db->fetchAll(
    "SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id=c.id AND status=1) AS product_count
     FROM categories c WHERE c.status=1 ORDER BY c.sort_order,c.name"
);
$edit_cat = isset($_GET['edit']) ? $db->fetch("SELECT * FROM categories WHERE id=?", [(int)$_GET['edit']]) : null;
?>

<?= show_flash('admin') ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-form-card">
            <h6 class="fw-700 mb-3"><?= $edit_cat ? 'Edit Category' : 'Add Category' ?></h6>
            <form method="POST">
                <?= csrf_field() ?>
                <?php if ($edit_cat): ?><input type="hidden" name="edit_id" value="<?= $edit_cat['id'] ?>"><?php endif; ?>
                <div class="mb-3">
                    <label class="form-label-sm">Name *</label>
                    <input type="text" name="name" class="form-control-nova" value="<?= e($edit_cat['name'] ?? '') ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Font Awesome Icon class</label>
                    <input type="text" name="icon" class="form-control-nova" value="<?= e($edit_cat['icon'] ?? 'fa-tag') ?>" placeholder="e.g. fa-spa">
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Color</label>
                    <input type="color" name="color" class="form-control form-control-sm" value="<?= e($edit_cat['color'] ?? '#16a34a') ?>" style="width:80px;height:36px">
                </div>
                <button type="submit" class="btn btn-primary"><?= $edit_cat ? 'Update' : 'Add Category' ?></button>
                <?php if ($edit_cat): ?><a href="<?= BASE_URL ?>/admin/categories.php" class="btn btn-outline-secondary ms-2">Cancel</a><?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="admin-table-card">
            <table class="table table-nova mb-0">
                <thead><tr><th>Category</th><th>Icon</th><th>Products</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="width:32px;height:32px;border-radius:50%;background:<?= e($cat['color']) ?>20;display:flex;align-items:center;justify-content:center">
                                    <i class="fas <?= e($cat['icon']) ?>" style="color:<?= e($cat['color']) ?>;font-size:.85rem"></i>
                                </div>
                                <span class="fw-600 small"><?= e($cat['name']) ?></span>
                            </div>
                        </td>
                        <td class="small text-muted"><?= e($cat['icon']) ?></td>
                        <td><?= $cat['product_count'] ?></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="?edit=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                <a href="?delete=<?= $cat['id'] ?>&csrf_token=<?= csrf_token() ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete category?"><i class="fas fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
