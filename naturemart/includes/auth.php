<?php
require_once __DIR__ . '/functions.php';

function is_logged_in(): bool { return isset($_SESSION['user_id']); }
function is_admin(): bool     { return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'; }

function require_login(string $redirect = ''): void {
    if (!is_logged_in()) {
        $back = $redirect ?: $_SERVER['REQUEST_URI'];
        flash('auth', 'Please login to continue.', 'warning');
        redirect(BASE_URL . '/pages/login.php?next=' . urlencode($back));
    }
}

function require_admin(): void {
    if (!is_admin()) {
        http_response_code(403);
        redirect(BASE_URL . '/index.php');
    }
}

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['user_role'] = $user['role'];

    // Merge guest cart → DB cart
    if (!empty($_SESSION['cart'])) {
        $db = Database::getInstance();
        foreach ($_SESSION['cart'] as $pid => $entry) {
            $existing = $db->fetch("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?", [$user['id'], $pid]);
            if ($existing) {
                $db->update('cart', ['quantity' => $existing['quantity'] + $entry['qty']], 'id=?', [$existing['id']]);
            } else {
                $db->insert('cart', ['user_id' => $user['id'], 'product_id' => $pid, 'quantity' => $entry['qty']]);
            }
        }
        unset($_SESSION['cart']);
    }
}

function logout_user(): void {
    session_unset();
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return Database::getInstance()->fetch(
        "SELECT id,name,email,phone,address,city,role FROM users WHERE id=?",
        [$_SESSION['user_id']]
    );
}
