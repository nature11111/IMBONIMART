<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// 🔒 SECURITY: Require user to be logged in for cart API
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? '';
$db     = Database::getInstance();

function json_out(array $data): never {
    echo json_encode($data);
    exit;
}

function build_response(array $extra = []): array {
    $totals = cart_totals();
    return array_merge(['success' => true, 'cart_count' => cart_count()], $totals, $extra);
}

switch ($action) {

    case 'add': {
        $pid = (int)($body['product_id'] ?? 0);
        $qty = max(1, (int)($body['quantity'] ?? 1));

        $product = $db->fetch("SELECT id, name, stock FROM products WHERE id=? AND status=1", [$pid]);
        if (!$product) json_out(['success' => false, 'message' => 'Product not found']);
        if ($product['stock'] < $qty) json_out(['success' => false, 'message' => 'Not enough stock']);

        if (is_logged_in()) {
            $uid      = $_SESSION['user_id'];
            $existing = $db->fetch("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=?", [$uid, $pid]);
            if ($existing) {
                $new_qty = min($existing['quantity'] + $qty, $product['stock']);
                $db->update('cart', ['quantity' => $new_qty], 'id=?', [$existing['id']]);
            } else {
                $db->insert('cart', ['user_id' => $uid, 'product_id' => $pid, 'quantity' => $qty]);
            }
        } else {
            if (!isset($_SESSION['cart'][$pid])) {
                $_SESSION['cart'][$pid] = ['qty' => 0];
            }
            $_SESSION['cart'][$pid]['qty'] = min($_SESSION['cart'][$pid]['qty'] + $qty, $product['stock']);
        }
        json_out(build_response(['message' => '"' . $product['name'] . '" added to cart']));
    }

    case 'update': {
        $cart_id = (int)($body['cart_id'] ?? 0);
        $qty     = max(1, (int)($body['quantity'] ?? 1));

        if (is_logged_in()) {
            $row = $db->fetch("SELECT c.id, p.stock FROM cart c JOIN products p ON p.id=c.product_id WHERE c.id=? AND c.user_id=?",
                [$cart_id, $_SESSION['user_id']]);
            if ($row) {
                $db->update('cart', ['quantity' => min($qty, $row['stock'])], 'id=?', [$cart_id]);
            }
        } else {
            $items = get_cart_items();
            foreach ($items as $item) {
                if ($item['id'] == $cart_id) {
                    $_SESSION['cart'][$item['product_id']]['qty'] = min($qty, $item['stock']);
                    break;
                }
            }
        }
        json_out(build_response());
    }

    case 'remove': {
        $cart_id = (int)($body['cart_id'] ?? 0);

        if (is_logged_in()) {
            $db->delete('cart', 'id=? AND user_id=?', [$cart_id, $_SESSION['user_id']]);
        } else {
            $items = get_cart_items();
            foreach ($items as $item) {
                if ($item['id'] == $cart_id) {
                    unset($_SESSION['cart'][$item['product_id']]);
                    break;
                }
            }
        }
        json_out(build_response(['message' => 'Item removed']));
    }

    case 'apply_coupon': {
        $code   = strtoupper(trim($body['code'] ?? ''));
        $coupon = $db->fetch(
            "SELECT * FROM coupons WHERE code=? AND status=1 AND (expires_at IS NULL OR expires_at >= CURDATE())
             AND (uses_limit IS NULL OR uses_count < uses_limit)",
            [$code]
        );
        if (!$coupon) json_out(['success' => false, 'message' => 'Invalid or expired coupon code']);

        $subtotal = cart_totals()['subtotal'];
        if ($subtotal < $coupon['min_order']) {
            json_out(['success' => false, 'message' => 'Minimum order ' . money((float)$coupon['min_order']) . ' required for this coupon']);
        }

        $discount = $coupon['type'] === 'percentage'
            ? round($subtotal * $coupon['discount'] / 100, 2)
            : (float)$coupon['discount'];
        $discount = min($discount, $subtotal);

        $_SESSION['coupon_code']     = $code;
        $_SESSION['coupon_discount'] = $discount;

        json_out(build_response(['message' => 'Coupon applied! You save ' . money($discount)]));
    }

    default:
        json_out(['success' => false, 'message' => 'Unknown action']);
}
