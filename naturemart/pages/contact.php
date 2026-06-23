<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    $success = true;
}

$page_title = t('contact_title');
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="page-hero">
    <div class="container-xl">
        <h1><?= t('contact_title') ?></h1>
        <nav><ol class="breadcrumb breadcrumb-nova mt-2">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>"><?= t('home') ?></a></li>
            <li class="breadcrumb-item active"><?= t('contact') ?></li>
        </ol></nav>
    </div>
</div>

<section class="py-5">
    <div class="container-xl">
        <div class="row g-5">
            <div class="col-lg-4">
                <h4 class="fw-800 mb-4"><?= t('get_in_touch') ?></h4>
                <?php foreach ([
                    ['fas fa-map-marker-alt','var(--primary)', 'contact_address', get_setting('site_address','KG 15 Ave, Kigali, Rwanda')],
                    ['fas fa-phone','var(--success)', 'contact_phone', get_setting('site_phone',WHATSAPP)],
                    ['fas fa-envelope','var(--secondary)', 'contact_email', get_setting('site_email',ADMIN_EMAIL)],
                    ['fab fa-whatsapp','#25d366', 'whatsapp', get_setting('whatsapp',WHATSAPP)],
                ] as [$icon,$color,$label_key,$val]): ?>
                <div class="d-flex gap-3 mb-4">
                    <div style="width:44px;height:44px;background:<?= $color ?>20;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="<?= $icon ?>" style="color:<?= $color ?>"></i>
                    </div>
                    <div>
                        <div class="fw-600 small"><?= t($label_key) ?></div>
                        <div class="text-muted small"><?= e($val) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="col-lg-8">
                <div class="bg-white rounded-3 p-4 shadow-sm">
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?= t('msg_sent') ?>
                    </div>
                    <?php endif; ?>
                    <h5 class="fw-700 mb-4"><?= t('send_message_title') ?></h5>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-600"><?= t('name_label') ?></label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-600"><?= t('email_label2') ?></label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-600"><?= t('subject_label') ?></label>
                                <input type="text" name="subject" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-600"><?= t('message_label') ?></label>
                                <textarea name="message" class="form-control" rows="5" required></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn-primary-nova">
                                    <i class="fas fa-paper-plane me-2"></i><?= t('send_msg_btn') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
