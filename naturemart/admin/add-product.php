<?php
$edit_id = (int)($_GET['id'] ?? 0);
$product = null;
$admin_title = $edit_id ? 'Edit Product' : 'Add Product';
require_once __DIR__ . '/includes/header.php';

$db = Database::getInstance();
if ($edit_id) $product = $db->fetch("SELECT * FROM products WHERE id=?", [$edit_id]);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $errors[] = 'Security error.'; }
    else {
        $name       = trim($_POST['name'] ?? '');
        $price      = (float)($_POST['price'] ?? 0);
        $sale_price = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
        $category   = (int)($_POST['category_id'] ?? 0);
        $stock      = (int)($_POST['stock'] ?? 0);
        $desc       = trim($_POST['description'] ?? '');
        $short      = trim($_POST['short_desc'] ?? '');
        $featured   = isset($_POST['featured']) ? 1 : 0;
        $is_new     = isset($_POST['is_new']) ? 1 : 0;
        $sku        = trim($_POST['sku'] ?? '');

        if (!$name) $errors[] = 'Product name required.';
        if ($price <= 0) $errors[] = 'Valid price required.';

        if (empty($errors)) {
            // Handle image upload with validation
            $image = $product['image'] ?? 'placeholder.jpg';
            if (!empty($_FILES['image']['name'])) {
                // 🔒 SECURITY: Validate file upload
                $uploadError = validate_upload($_FILES['image']);
                if ($uploadError) {
                    $errors[] = $uploadError;
                } else {
                    $ext   = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $new_name = 'prod_' . time() . '_' . rand(100,999) . '.' . $ext;
                    $dest     = __DIR__ . '/../uploads/products/' . $new_name;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                        // Log successful upload
                        Logger::activity($_SESSION['user_email'], 'product_image_uploaded', [
                            'product_id' => $edit_id ?: 'new',
                            'filename' => $new_name
                        ]);
                        $image = $new_name;
                    } else {
                        $errors[] = 'Failed to save image. Check folder permissions.';
                    }
                }
            }

            if (empty($errors)) {
                $slug_val = slug($name) . ($edit_id ? '' : '-' . time());
                $data = [
                    'name' => $name, 'slug' => $slug_val, 'sku' => $sku,
                    'price' => $price, 'sale_price' => $sale_price,
                    'category_id' => $category ?: null, 'stock' => $stock,
                    'description' => $desc, 'short_desc' => $short,
                    'image' => $image, 'featured' => $featured, 'is_new' => $is_new,
                ];
                if ($edit_id) {
                    $db->update('products', $data, 'id=?', [$edit_id]);
                    flash('admin', 'Product updated.');
                } else {
                    $db->insert('products', $data);
                    flash('admin', 'Product added.');
                }
                redirect(BASE_URL . '/admin/products.php');
            }
        }
    }
}
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary btn-sm">
        <i class="fas fa-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-700"><?= $admin_title ?></h5>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger mb-3">
    <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="admin-form-card">
                <h6 class="fw-700 mb-4">Product Information</h6>
                <div class="mb-3">
                    <label class="form-label-sm">Product Name *</label>
                    <input type="text" name="name" class="form-control-nova" value="<?= e($product['name'] ?? $_POST['name'] ?? '') ?>" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label-sm">SKU</label>
                        <input type="text" name="sku" class="form-control-nova" value="<?= e($product['sku'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-sm">Regular Price (RWF) *</label>
                        <input type="number" name="price" class="form-control-nova" step="1" value="<?= $product['price'] ?? '' ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label-sm">Sale Price (RWF)</label>
                        <input type="number" name="sale_price" class="form-control-nova" step="1" value="<?= $product['sale_price'] ?? '' ?>" placeholder="Leave blank for no sale">
                    </div>
                </div>
                <div class="mt-3 mb-3">
                    <label class="form-label-sm">Short Description</label>
                    <input type="text" name="short_desc" class="form-control-nova" value="<?= e($product['short_desc'] ?? '') ?>" maxlength="300" placeholder="One-line summary shown on product card">
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Full Description</label>
                    <textarea name="description" class="form-control-nova" rows="5"><?= e($product['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Category & Stock -->
            <div class="admin-form-card mb-4">
                <h6 class="fw-700 mb-3">Organization</h6>
                <div class="mb-3">
                    <label class="form-label-sm">Category</label>
                    <select name="category_id" class="form-control-nova">
                        <option value="">-- Select --</option>
                        <?php foreach ($_categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($product['category_id'] ?? 0) == $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Stock Quantity</label>
                    <input type="number" name="stock" class="form-control-nova" value="<?= $product['stock'] ?? 0 ?>" min="0">
                </div>
                <div class="d-flex gap-4">
                    <label class="d-flex align-items-center gap-2 small" style="cursor:pointer">
                        <input type="checkbox" name="featured" <?= !empty($product['featured']) ? 'checked' : '' ?>>
                        Featured
                    </label>
                    <label class="d-flex align-items-center gap-2 small" style="cursor:pointer">
                        <input type="checkbox" name="is_new" <?= !empty($product['is_new']) ? 'checked' : '' ?>>
                        New Arrival
                    </label>
                </div>
            </div>

            <!-- Image -->
            <div class="admin-form-card">
                <h6 class="fw-700 mb-3">Product Image</h6>
                <?php if (!empty($product['image']) && $product['image'] !== 'placeholder.jpg'): ?>
                <img src="<?= get_product_image($product['image']) ?>" id="imgPreview"
                     style="width:100%;border-radius:8px;margin-bottom:12px;object-fit:cover;height:180px">
                <?php else: ?>
                <img id="imgPreview" src="<?= ASSETS_URL ?>/images/placeholder.svg"
                     style="width:100%;border-radius:8px;margin-bottom:12px;height:180px;object-fit:contain;background:#f0f4f8;display:none">
                <?php endif; ?>
                <input type="file" name="image" class="form-control-nova" accept="image/*" data-preview="imgPreview">
                <p class="text-muted small mt-1">JPG, PNG, WebP. Max 2MB.</p>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-3">
        <button type="submit" class="btn-primary-nova">
            <i class="fas fa-save me-2"></i><?= $edit_id ? 'Update Product' : 'Add Product' ?>
        </button>
        <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
