<?php
$admin_title = 'Coupons';
require_once __DIR__ . '/includes/header.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $code      = strtoupper(trim($_POST['code'] ?? ''));
    $discount  = (float)($_POST['discount'] ?? 0);
    $type      = $_POST['type'] === 'percentage' ? 'percentage' : 'fixed';
    $min_order = (float)($_POST['min_order'] ?? 0);
    $limit     = $_POST['uses_limit'] !== '' ? (int)$_POST['uses_limit'] : null;
    $expires   = $_POST['expires_at'] ?: null;
    $edit      = (int)($_POST['edit_id'] ?? 0);

    if ($code && $discount > 0) {
        $data = ['code'=>$code,'discount'=>$discount,'type'=>$type,'min_order'=>$min_order,'uses_limit'=>$limit,'expires_at'=>$expires,'status'=>1];
        if ($edit) {
            $db->update('coupons', $data, 'id=?', [$edit]);
            flash('admin', 'Coupon updated.');
        } else {
            $db->insert('coupons', $data);
            flash('admin', 'Coupon created.');
        }
        redirect(BASE_URL . '/admin/coupons.php');
    }
}
if (isset($_GET['delete']) && csrf_verify()) {
    $db->delete('coupons', 'id=?', [(int)$_GET['delete']]);
    flash('admin', 'Coupon deleted.');
    redirect(BASE_URL . '/admin/coupons.php');
}
$coupons  = $db->fetchAll("SELECT * FROM coupons ORDER BY created_at DESC");
$edit_c   = isset($_GET['edit']) ? $db->fetch("SELECT * FROM coupons WHERE id=?", [(int)$_GET['edit']]) : null;
?>

<?= show_flash('admin') ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="admin-form-card">
            <h6 class="fw-700 mb-3"><?= $edit_c ? 'Edit Coupon' : 'Create Coupon' ?></h6>
            <form method="POST">
                <?= csrf_field() ?>
                <?php if ($edit_c): ?><input type="hidden" name="edit_id" value="<?= $edit_c['id'] ?>"><?php endif; ?>
                <div class="mb-3">
                    <label class="form-label-sm">Coupon Code *</label>
                    <input type="text" name="code" class="form-control-nova" value="<?= e($edit_c['code'] ?? '') ?>" required placeholder="e.g. SAVE20">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label-sm">Discount *</label>
                        <input type="number" name="discount" class="form-control-nova" value="<?= $edit_c['discount'] ?? '' ?>" step="0.01" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label-sm">Type</label>
                        <select name="type" class="form-control-nova">
                            <option value="fixed" <?= ($edit_c['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed</option>
                            <option value="percentage" <?= ($edit_c['type'] ?? '') === 'percentage' ? 'selected' : '' ?>>%</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Min Order (RWF)</label>
                    <input type="number" name="min_order" class="form-control-nova" value="<?= $edit_c['min_order'] ?? 0 ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Uses Limit</label>
                    <input type="number" name="uses_limit" class="form-control-nova" value="<?= $edit_c['uses_limit'] ?? '' ?>" placeholder="Unlimited">
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Expires At</label>
                    <input type="date" name="expires_at" class="form-control-nova" value="<?= $edit_c['expires_at'] ?? '' ?>">
                </div>
                <button type="submit" class="btn btn-primary"><?= $edit_c ? 'Update' : 'Create' ?></button>
                <?php if ($edit_c): ?><a href="<?= BASE_URL ?>/admin/coupons.php" class="btn btn-outline-secondary ms-2">Cancel</a><?php endif; ?>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="admin-table-card">
            <table class="table table-nova mb-0">
                <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Uses</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($coupons as $c): ?>
                    <tr>
                        <td class="fw-700"><?= e($c['code']) ?></td>
                        <td><?= $c['type'] === 'percentage' ? $c['discount'].'%' : money($c['discount']) ?></td>
                        <td><?= money($c['min_order']) ?></td>
                        <td><?= $c['uses_count'] ?><?= $c['uses_limit'] ? '/'.$c['uses_limit'] : '' ?></td>
                        <td class="small"><?= $c['expires_at'] ? date('M j, Y', strtotime($c['expires_at'])) : 'Never' ?></td>
                        <td><span class="badge-status <?= $c['status'] ? 'badge-delivered' : 'badge-cancelled' ?>"><?= $c['status'] ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="?edit=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                <a href="?delete=<?= $c['id'] ?>&csrf_token=<?= csrf_token() ?>" class="btn btn-sm btn-outline-danger" data-confirm="Delete coupon?"><i class="fas fa-trash"></i></a>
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
