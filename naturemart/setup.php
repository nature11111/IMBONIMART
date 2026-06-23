<?php
/**
 * NatureMart Setup Script
 * Run once at: http://localhost/naturemart/setup.php
 * DELETE this file after setup is complete.
 */

// Load configuration first
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

// 🔒 PROTECT: Only allow in development
if ($_ENV['APP_ENV'] === 'production') {
    http_response_code(404);
    die('Not found');
}

define('SETUP_SECRET', 'naturemart-setup-2026');

$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['secret'] ?? '') !== SETUP_SECRET) {
        $error = 'Invalid setup secret.';
    } else {
        try {
            $db    = Database::getInstance();
            $pdo   = $db->getConnection();
            $email = trim($_POST['email'] ?? 'admin@naturemart.rw');
            $name  = trim($_POST['name']  ?? 'Admin NatureMart');
            $pass  = $_POST['password']   ?? 'admin123';
            $hash  = password_hash($pass, PASSWORD_DEFAULT);

            $pdo->prepare(
                "INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'admin', 1)
                 ON DUPLICATE KEY UPDATE password=VALUES(password), role='admin'"
            )->execute([$name, $email, $hash]);

            $message = "Setup complete! Admin created: <strong>$email</strong> | Password: <strong>$pass</strong>";
        } catch (Exception $e) {
            $error = 'Error: ' . htmlspecialchars($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>NatureMart Setup</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700;800&display=swap" rel="stylesheet">
    <style>body{font-family:'Inter',sans-serif;background:#052e16;min-height:100vh;display:flex;align-items:center}</style>
</head>
<body>
<div class="container" style="max-width:480px">
    <div class="bg-white rounded-4 p-5 shadow-lg">
        <h3 class="fw-800 mb-1">Nature<span style="color:#16a34a">Mart</span> Setup</h3>
        <p class="text-muted small mb-4">Create admin account to get started.</p>

        <?php if ($message): ?><div class="alert alert-success"><?= $message ?><br><br><a href="<?= BASE_URL ?>/admin/">Go to Admin →</a></div><?php endif; ?>
        <?php if ($error):   ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

        <?php if (!$message): ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-600 small">Setup Secret *</label>
                <input type="text" name="secret" class="form-control" placeholder="<?= SETUP_SECRET ?>">
                <div class="form-text">Default: <?= SETUP_SECRET ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-600 small">Admin Name</label>
                <input type="text" name="name" class="form-control" value="Admin NatureMart">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600 small">Admin Email</label>
                <input type="email" name="email" class="form-control" value="admin@naturemart.rw">
            </div>
            <div class="mb-3">
                <label class="form-label fw-600 small">Admin Password</label>
                <input type="text" name="password" class="form-control" value="admin123">
            </div>
            <button type="submit" class="btn btn-primary w-100">Run Setup</button>
        </form>
        <?php endif; ?>

        <hr>
        <p class="text-muted small mb-0">
            <strong>After setup:</strong> Import <code>database/naturemart.sql</code> in phpMyAdmin, then delete <code>setup.php</code>.
        </p>
    </div>
</div>
</body>
</html>
