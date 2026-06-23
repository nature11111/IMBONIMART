<?php
$admin_title = 'Settings';
require_once __DIR__ . '/includes/header.php';
$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $fields = ['site_name','site_email','site_phone','site_address','currency','shipping_cost','free_shipping_min','whatsapp','momo_number','airtel_number'];
    foreach ($fields as $key) {
        $val = trim($_POST[$key] ?? '');
        $existing = $db->fetch("SELECT id FROM settings WHERE `key`=?", [$key]);
        if ($existing) {
            $db->update('settings', ['value'=>$val], '`key`=?', [$key]);
        } else {
            $db->insert('settings', ['key'=>$key,'value'=>$val]);
        }
    }
    flash('admin', 'Settings saved.');
    redirect(BASE_URL . '/admin/settings.php');
}
// Load all settings into array
$rows = $db->fetchAll("SELECT `key`, value FROM settings");
$settings = array_column($rows, 'value', 'key');
?>

<?= show_flash('admin') ?>

<h5 class="fw-700 mb-4">Site Settings</h5>
<form method="POST">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="admin-form-card">
                <h6 class="fw-700 mb-3">General</h6>
                <?php foreach ([
                    ['site_name','Site Name','text'],
                    ['site_email','Email','email'],
                    ['site_phone','Phone','text'],
                    ['site_address','Address','text'],
                    ['currency','Currency Code (e.g. RWF)','text'],
                ] as [$key,$label,$type]): ?>
                <div class="mb-3">
                    <label class="form-label-sm"><?= $label ?></label>
                    <input type="<?= $type ?>" name="<?= $key ?>" class="form-control-nova"
                           value="<?= e($settings[$key] ?? '') ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="admin-form-card mb-4">
                <h6 class="fw-700 mb-3">Shipping</h6>
                <div class="mb-3">
                    <label class="form-label-sm">Shipping Cost (RWF)</label>
                    <input type="number" name="shipping_cost" class="form-control-nova" value="<?= e($settings['shipping_cost'] ?? 2000) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label-sm">Free Shipping Min Order (RWF)</label>
                    <input type="number" name="free_shipping_min" class="form-control-nova" value="<?= e($settings['free_shipping_min'] ?? 100000) ?>">
                </div>
            </div>
            <div class="admin-form-card">
                <h6 class="fw-700 mb-3">Payments</h6>
                <?php foreach ([
                    ['whatsapp','WhatsApp Number'],
                    ['momo_number','MTN MoMo Number'],
                    ['airtel_number','Airtel Money Number'],
                ] as [$key,$label]): ?>
                <div class="mb-3">
                    <label class="form-label-sm"><?= $label ?></label>
                    <input type="text" name="<?= $key ?>" class="form-control-nova"
                           value="<?= e($settings[$key] ?? '') ?>">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="mt-4">
        <button type="submit" class="btn-primary-nova">
            <i class="fas fa-save me-2"></i>Save Settings
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
