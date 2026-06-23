<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (is_logged_in()) redirect(BASE_URL);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) { $errors[] = t('security_error'); }
    else {
        $name     = trim($_POST['name']     ?? '');
        $email    = trim($_POST['email']    ?? '');
        $phone    = trim($_POST['phone']    ?? '');
        $password = $_POST['password']      ?? '';
        $confirm  = $_POST['confirm']       ?? '';

        if (strlen($name) < 2)                         $errors[] = 'Name must be at least 2 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($password) < 6)                     $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm)                    $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $db = Database::getInstance();
            if ($db->fetch("SELECT id FROM users WHERE email=?", [$email])) {
                $errors[] = 'Email already registered.';
            } else {
                $id = $db->insert('users', [
                    'name'     => $name,
                    'email'    => $email,
                    'phone'    => $phone,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'role'     => 'customer',
                ]);
                login_user($db->fetch("SELECT * FROM users WHERE id=?", [$id]));
                redirect(BASE_URL);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= t('create_acct_title') ?> — NatureMart</title>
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
        <div class="auth-card" style="max-width:520px">
            <div class="auth-logo">
                <a href="<?= BASE_URL ?>" class="logo-text">Nature<span>Mart</span></a>
            </div>
            <!-- Language Switcher -->
            <div class="lang-sw">
                <a href="?lang=en" class="<?= current_lang()==='en'?'active':'' ?>">EN</a>
                <a href="?lang=rw" class="<?= current_lang()==='rw'?'active':'' ?>">RW</a>
            </div>
            <h2 class="auth-title"><?= t('create_acct_title') ?></h2>
            <p class="auth-subtitle"><?= t('join_desc') ?></p>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger py-2 px-3 small">
                <?php foreach ($errors as $e): ?><div><?= e($e) ?></div><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="form-floating mb-3">
                    <input type="text" class="form-control" name="name" id="name"
                           placeholder="Name" value="<?= e($_POST['name'] ?? '') ?>" required>
                    <label for="name"><i class="fas fa-user me-2"></i><?= t('full_name_label') ?></label>
                </div>
                <div class="form-floating mb-3">
                    <input type="email" class="form-control" name="email" id="email"
                           placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
                    <label for="email"><i class="fas fa-envelope me-2"></i><?= t('email_label') ?></label>
                </div>
                <div class="form-floating mb-3">
                    <input type="tel" class="form-control" name="phone" id="phone"
                           placeholder="Phone" value="<?= e($_POST['phone'] ?? '') ?>">
                    <label for="phone"><i class="fas fa-phone me-2"></i><?= t('phone_label') ?></label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" class="form-control" name="password" id="password" placeholder="Password" required>
                    <label for="password"><i class="fas fa-lock me-2"></i><?= t('password_label') ?></label>
                </div>
                <div class="form-floating mb-3">
                    <input type="password" class="form-control" name="confirm" id="confirm" placeholder="Confirm" required>
                    <label for="confirm"><i class="fas fa-lock me-2"></i><?= t('confirm_password') ?></label>
                </div>
                <div class="form-check mb-3 small">
                    <input type="checkbox" class="form-check-input" id="terms" required>
                    <label for="terms" class="form-check-label"><?= t('terms_agree') ?> <a href="#"><?= t('terms_link') ?></a></label>
                </div>
                <button type="submit" class="btn-auth">
                    <i class="fas fa-user-plus me-2"></i><?= t('create_acct_btn') ?>
                </button>
            </form>

            <div class="auth-divider"><span><?= t('already_account') ?></span></div>
            <div class="text-center">
                <a href="<?= BASE_URL ?>/pages/login.php" class="btn btn-outline-primary w-100"><?= t('sign_in') ?></a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
