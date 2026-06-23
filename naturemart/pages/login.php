<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in()) redirect(BASE_URL);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $error = t('security_error'); }
    else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $db       = Database::getInstance();
        $user     = $db->fetch("SELECT * FROM users WHERE email=? AND status=1", [$email]);
        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            $next = $_GET['next'] ?? '';
            redirect($next && str_starts_with($next, '/') ? BASE_URL . $next : BASE_URL);
        } else {
            $error = t('invalid_creds');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= t('sign_in') ?> — NatureMart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
    <style>
    .lang-sw{display:flex;align-items:center;gap:6px;justify-content:center;margin-bottom:12px}
    .lang-sw a{color:#6b7280;text-decoration:none;font-size:.8rem;font-weight:600;padding:3px 10px;border-radius:4px;border:1px solid #e5e7eb}
    .lang-sw a.active,.lang-sw a:hover{background:#16a34a;color:#fff;border-color:#16a34a}
    </style>
</head>
<body>
<div class="auth-page">
    <div class="container">
        <div class="auth-card">
            <div class="auth-logo">
                <a href="<?= BASE_URL ?>" class="logo-text">Nature<span>Mart</span></a>
            </div>
            <!-- Language Switcher -->
            <div class="lang-sw">
                <a href="?lang=en<?= isset($_GET['next']) ? '&next='.urlencode($_GET['next']) : '' ?>" class="<?= current_lang()==='en'?'active':'' ?>">EN</a>
                <a href="?lang=rw<?= isset($_GET['next']) ? '&next='.urlencode($_GET['next']) : '' ?>" class="<?= current_lang()==='rw'?'active':'' ?>">RW</a>
            </div>
            <h2 class="auth-title"><?= t('welcome_back') ?></h2>
            <p class="auth-subtitle"><?= t('sign_in_subtitle') ?></p>

            <?php if ($error): ?>
            <div class="alert alert-danger py-2 px-3 small"><?= e($error) ?></div>
            <?php endif; ?>
            <?= show_flash('auth') ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-floating mb-3">
                    <input type="email" class="form-control" id="email" name="email"
                           placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
                    <label for="email"><i class="fas fa-envelope me-2"></i><?= t('email_label') ?></label>
                </div>
                <div class="form-floating mb-1 position-relative">
                    <input type="password" class="form-control" id="password" name="password"
                           placeholder="Password" required>
                    <label for="password"><i class="fas fa-lock me-2"></i><?= t('password_label') ?></label>
                </div>
                <div class="text-end mb-3">
                    <a href="#" class="small text-muted"><?= t('forgot_password') ?></a>
                </div>
                <button type="submit" class="btn-auth">
                    <i class="fas fa-sign-in-alt me-2"></i><?= t('sign_in') ?>
                </button>
            </form>

            <div class="auth-divider"><span><?= t('no_account') ?></span></div>
            <div class="text-center">
                <a href="<?= BASE_URL ?>/pages/register.php" class="btn btn-outline-primary w-100">
                    <?= t('create_account') ?>
                </a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
