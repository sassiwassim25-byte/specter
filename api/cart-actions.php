<?php
/**
 * Spectre — Cart API (add, update, remove)
 */
declare(strict_types=1);

header('Content-Type: application/json');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/cart.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.', 'data' => null]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || !verify_csrf($input['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.', 'data' => null]);
    exit;
}

$action = sanitize_input((string) ($input['action'] ?? ''));

try {
    switch ($action) {
        case 'add':
            $productId = (int) ($input['product_id'] ?? 0);
            $size = sanitize_input((string) ($input['size'] ?? ''));
            $quantity = max(1, (int) ($input['quantity'] ?? 1));

            if ($productId <= 0 || $size === '') {
                throw new InvalidArgumentException('Product and size required.');
            }

            require_once dirname(__DIR__) . '/includes/db.php';
            $pdo = get_db();
            $p = $pdo->prepare('SELECT sizes_available FROM products WHERE id = :id LIMIT 1');
            $p->execute(['id' => $productId]);
            $product = $p->fetch();
            if (!$product) {
                throw new InvalidArgumentException('Product not found.');
            }
            $sizes = json_decode($product['sizes_available'], true);
            if (!is_array($sizes) || !in_array($size, $sizes, true)) {
                throw new InvalidArgumentException('Invalid size for this product.');
            }

            if (!add_to_cart($productId, $size, $quantity)) {
                throw new RuntimeException('Could not add to cart.');
            }

            echo json_encode([
                'success' => true,
                'message' => 'Added to cart.',
                'data'    => ['items' => get_cart_items(), 'subtotal' => cart_subtotal(get_cart_items())],
            ]);
            break;

        case 'update':
            $cartId = !empty($input['cart_id']) ? (int) $input['cart_id'] : null;
            $productId = (int) ($input['product_id'] ?? 0);
            $size = sanitize_input((string) ($input['size'] ?? ''));
            $quantity = (int) ($input['quantity'] ?? 1);

            if (!update_cart_quantity($cartId, $productId, $size, $quantity)) {
                throw new RuntimeException('Could not update cart.');
            }

            echo json_encode([
                'success' => true,
                'message' => 'Cart updated.',
                'data'    => ['items' => get_cart_items(), 'subtotal' => cart_subtotal(get_cart_items())],
            ]);
            break;

        case 'remove':
            $cartId = !empty($input['cart_id']) ? (int) $input['cart_id'] : null;
            $productId = (int) ($input['product_id'] ?? 0);
            $size = sanitize_input((string) ($input['size'] ?? ''));

            if (!remove_from_cart($cartId, $productId, $size)) {
                throw new RuntimeException('Could not remove item.');
            }

            echo json_encode([
                'success' => true,
                'message' => 'Item removed.',
                'data'    => ['items' => get_cart_items(), 'subtotal' => cart_subtotal(get_cart_items())],
            ]);
            break;

        case 'list':
            $items = get_cart_items();
            echo json_encode([
                'success' => true,
                'message' => 'Cart loaded.',
                'data'    => ['items' => $items, 'subtotal' => cart_subtotal($items)],
            ]);
            break;

        default:
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Invalid action.', 'data' => null]);
    }
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $e->getMessage(), 'data' => null]);
} catch (Throwable $e) {
    error_log('Cart API: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Cart action failed.', 'data' => null]);
}
