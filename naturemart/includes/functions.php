<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/Logger.php';

// -- Output helpers
function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

function money(float $amount): string {
    return CURRENCY_SYM . number_format($amount, 0, '.', ',');
}

function slug(string $str): string {
    return strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($str)), '-'));
}

function redirect(string $url): never {
    header("Location: $url");
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function csrf_verify(): bool {
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}

function flash(string $key, string $msg, string $type = 'success'): void {
    $_SESSION['flash'][$key] = ['msg' => $msg, 'type' => $type];
}

function get_flash(string $key): ?array {
    if (isset($_SESSION['flash'][$key])) {
        $f = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $f;
    }
    return null;
}

function show_flash(string $key): string {
    $f = get_flash($key);
    if (!$f) return '';
    $cls = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    return '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">' . e($f['msg']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

// -- Product helpers
function get_product_image(string $image): string {
    $path = __DIR__ . '/../uploads/products/' . $image;
    if ($image !== 'placeholder.jpg' && file_exists($path)) {
        return UPLOADS_URL . '/products/' . $image;
    }
    return ASSETS_URL . '/images/placeholder.svg';
}

function star_rating(float $rating, int $max = 5): string {
    $html = '';
    for ($i = 1; $i <= $max; $i++) {
        if ($i <= $rating)          $html .= '<i class="fas fa-star text-warning"></i>';
        elseif ($i - 0.5 <= $rating) $html .= '<i class="fas fa-star-half-alt text-warning"></i>';
        else                         $html .= '<i class="far fa-star text-warning"></i>';
    }
    return $html;
}

function get_categories(): array {
    return Database::getInstance()->fetchAll(
        "SELECT * FROM categories WHERE status=1 AND parent_id IS NULL ORDER BY sort_order,name"
    );
}

function get_setting(string $key, string $default = ''): string {
    $row = Database::getInstance()->fetch("SELECT value FROM settings WHERE `key`=?", [$key]);
    return $row ? (string)$row['value'] : $default;
}

// -- Cart helpers (session + DB merged)
function cart_count(): int {
    if (isset($_SESSION['user_id'])) {
        $row = Database::getInstance()->fetch(
            "SELECT SUM(quantity) AS total FROM cart WHERE user_id=?",
            [$_SESSION['user_id']]
        );
        return (int)($row['total'] ?? 0);
    }
    return array_sum(array_column($_SESSION['cart'] ?? [], 'qty'));
}

function get_cart_items(): array {
    $db = Database::getInstance();
    if (isset($_SESSION['user_id'])) {
        return $db->fetchAll(
            "SELECT c.id, c.quantity, p.id AS product_id, p.name, p.image,
                    COALESCE(p.sale_price, p.price) AS price, p.stock, p.slug
             FROM cart c JOIN products p ON p.id=c.product_id
             WHERE c.user_id=? AND p.status=1",
            [$_SESSION['user_id']]
        );
    }
    if (empty($_SESSION['cart'])) return [];
    $items = [];
    foreach ($_SESSION['cart'] as $pid => $entry) {
        $p = $db->fetch("SELECT id,name,image,price,sale_price,stock,slug FROM products WHERE id=? AND status=1", [$pid]);
        if ($p) {
            $p['quantity']   = $entry['qty'];
            $p['price']      = $p['sale_price'] ?? $p['price'];
            $p['product_id'] = $p['id'];
            $items[] = $p;
        }
    }
    return $items;
}

function cart_totals(): array {
    $items    = get_cart_items();
    $subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $items));
    $shipping = ($subtotal >= FREE_SHIPPING_MIN || $subtotal === 0.0) ? 0 : SHIPPING_COST;
    $discount = (float)($_SESSION['coupon_discount'] ?? 0);
    return [
        'subtotal' => $subtotal,
        'shipping' => $shipping,
        'discount' => $discount,
        'total'    => max(0, $subtotal + $shipping - $discount),
        'count'    => count($items),
    ];
}

function wishlist_ids(): array {
    if (!isset($_SESSION['user_id'])) return [];
    $rows = Database::getInstance()->fetchAll(
        "SELECT product_id FROM wishlist WHERE user_id=?", [$_SESSION['user_id']]
    );
    return array_column($rows, 'product_id');
}

// -- Pagination
function paginate(int $total, int $page, int $perPage): array {
    $pages = (int)ceil($total / $perPage);
    return [
        'total'   => $total,
        'pages'   => $pages,
        'current' => $page,
        'offset'  => ($page - 1) * $perPage,
        'limit'   => $perPage,
    ];
}

// -- Order number generator
function generate_order_number(): string {
    return 'IM-' . strtoupper(substr(uniqid(), -6)) . '-' . date('Ymd');
}

// -- UUID v4 generator (required for MTN MoMo API X-Reference-Id)
function generate_uuid(): string {
    $data    = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// -- File Upload Validation
function validate_upload(array $file): ?string {
    $maxSize = (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880); // 5MB default
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

    if (empty($file['name'])) {
        return null; // No file uploaded is ok
    }

    // Check file size
    if ($file['size'] > $maxSize) {
        return 'File size exceeds ' . ($maxSize / 1024 / 1024) . 'MB limit.';
    }

    // Check extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts)) {
        return 'File type must be: ' . implode(', ', $allowedExts);
    }

    // Verify actual MIME type (not just extension)
    if (function_exists('mime_content_type')) {
        $mime = mime_content_type($file['tmp_name']);
    } elseif (function_exists('finfo_file')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
    } else {
        $mime = $file['type']; // Fallback
    }

    if (!in_array($mime, $allowedMimes)) {
        return 'Invalid file content. Please upload a valid image.';
    }

    return null; // No error
}
