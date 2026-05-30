<?php
/**
 * Spectre — Cart helpers (session for guests, DB for logged-in users)
 */
declare(strict_types=1);

const GUEST_CART_KEY = 'guest_cart';

/**
 * @return list<array{product_id: int, size: string, quantity: int}>
 */
function get_guest_cart(): array
{
    if (empty($_SESSION[GUEST_CART_KEY]) || !is_array($_SESSION[GUEST_CART_KEY])) {
        return [];
    }
    return $_SESSION[GUEST_CART_KEY];
}

/**
 * @param list<array{product_id: int, size: string, quantity: int}> $cart
 */
function set_guest_cart(array $cart): void
{
    $_SESSION[GUEST_CART_KEY] = $cart;
}

/**
 * @return list<array<string, mixed>>
 */
function get_cart_items(): array
{
    require_once __DIR__ . '/db.php';
    $pdo = get_db();

    if (is_logged_in()) {
        $stmt = $pdo->prepare(
            'SELECT c.id AS cart_id, c.product_id, c.size, c.quantity,
                    p.name, p.price, p.category, p.stock
             FROM cart c
             INNER JOIN products p ON p.id = c.product_id
             WHERE c.user_id = :user_id
             ORDER BY c.added_at DESC'
        );
        $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
        return $stmt->fetchAll();
    }

    $items = [];
    foreach (get_guest_cart() as $entry) {
        $stmt = $pdo->prepare(
            'SELECT id, name, price, category, stock FROM products WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => (int) $entry['product_id']]);
        $product = $stmt->fetch();
        if (!$product) {
            continue;
        }
        $items[] = [
            'cart_id'    => null,
            'product_id' => (int) $product['id'],
            'size'       => $entry['size'],
            'quantity'   => (int) $entry['quantity'],
            'name'       => $product['name'],
            'price'      => $product['price'],
            'category'   => $product['category'],
            'stock'      => $product['stock'],
        ];
    }
    return $items;
}

function cart_subtotal(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += (float) $item['price'] * (int) $item['quantity'];
    }
    return round($total, 2);
}

function add_to_cart(int $productId, string $size, int $quantity): bool
{
    require_once __DIR__ . '/db.php';
    $pdo = get_db();

    $stmt = $pdo->prepare('SELECT id, stock FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();
    if (!$product || $quantity < 1) {
        return false;
    }

    if (is_logged_in()) {
        $userId = (int) $_SESSION['user_id'];
        $check = $pdo->prepare(
            'SELECT id, quantity FROM cart
             WHERE user_id = :user_id AND product_id = :product_id AND size = :size LIMIT 1'
        );
        $check->execute([
            'user_id'    => $userId,
            'product_id' => $productId,
            'size'       => $size,
        ]);
        $existing = $check->fetch();

        if ($existing) {
            $update = $pdo->prepare(
                'UPDATE cart SET quantity = quantity + :qty WHERE id = :id'
            );
            $update->execute(['qty' => $quantity, 'id' => (int) $existing['id']]);
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO cart (user_id, product_id, size, quantity)
                 VALUES (:user_id, :product_id, :size, :quantity)'
            );
            $insert->execute([
                'user_id'    => $userId,
                'product_id' => $productId,
                'size'       => $size,
                'quantity'   => $quantity,
            ]);
        }
        return true;
    }

    $cart = get_guest_cart();
    $found = false;
    foreach ($cart as &$entry) {
        if ((int) $entry['product_id'] === $productId && $entry['size'] === $size) {
            $entry['quantity'] += $quantity;
            $found = true;
            break;
        }
    }
    unset($entry);

    if (!$found) {
        $cart[] = [
            'product_id' => $productId,
            'size'       => $size,
            'quantity'   => $quantity,
        ];
    }
    set_guest_cart($cart);
    return true;
}

function update_cart_quantity(?int $cartId, int $productId, string $size, int $quantity): bool
{
    if ($quantity < 1) {
        return remove_from_cart($cartId, $productId, $size);
    }

    require_once __DIR__ . '/db.php';
    $pdo = get_db();

    if (is_logged_in() && $cartId) {
        $stmt = $pdo->prepare(
            'UPDATE cart SET quantity = :quantity
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'quantity' => $quantity,
            'id'       => $cartId,
            'user_id'  => (int) $_SESSION['user_id'],
        ]);
        return $stmt->rowCount() > 0;
    }

    $cart = get_guest_cart();
    foreach ($cart as &$entry) {
        if ((int) $entry['product_id'] === $productId && $entry['size'] === $size) {
            $entry['quantity'] = $quantity;
            set_guest_cart($cart);
            return true;
        }
    }
    return false;
}

function remove_from_cart(?int $cartId, int $productId, string $size): bool
{
    require_once __DIR__ . '/db.php';
    $pdo = get_db();

    if (is_logged_in() && $cartId) {
        $stmt = $pdo->prepare(
            'DELETE FROM cart WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $cartId, 'user_id' => (int) $_SESSION['user_id']]);
        return $stmt->rowCount() > 0;
    }

    $cart = array_values(array_filter(
        get_guest_cart(),
        fn($e) => !((int) $e['product_id'] === $productId && $e['size'] === $size)
    ));
    set_guest_cart($cart);
    return true;
}

function merge_guest_cart_into_db(int $userId): void
{
    $guest = get_guest_cart();
    if (count($guest) === 0) {
        return;
    }

    require_once __DIR__ . '/db.php';
    $pdo = get_db();

    foreach ($guest as $entry) {
        $check = $pdo->prepare(
            'SELECT id, quantity FROM cart
             WHERE user_id = :user_id AND product_id = :product_id AND size = :size LIMIT 1'
        );
        $check->execute([
            'user_id'    => $userId,
            'product_id' => (int) $entry['product_id'],
            'size'       => $entry['size'],
        ]);
        $existing = $check->fetch();

        if ($existing) {
            $update = $pdo->prepare(
                'UPDATE cart SET quantity = quantity + :qty WHERE id = :id'
            );
            $update->execute([
                'qty' => (int) $entry['quantity'],
                'id'  => (int) $existing['id'],
            ]);
        } else {
            $insert = $pdo->prepare(
                'INSERT INTO cart (user_id, product_id, size, quantity)
                 VALUES (:user_id, :product_id, :size, :quantity)'
            );
            $insert->execute([
                'user_id'    => $userId,
                'product_id' => (int) $entry['product_id'],
                'size'       => $entry['size'],
                'quantity'   => (int) $entry['quantity'],
            ]);
        }
    }

    unset($_SESSION[GUEST_CART_KEY]);
}

function clear_user_cart(int $userId): void
{
    require_once __DIR__ . '/db.php';
    $pdo = get_db();
    $stmt = $pdo->prepare('DELETE FROM cart WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $userId]);
    unset($_SESSION[GUEST_CART_KEY]);
}

function product_image_url(int $productId): string
{
    return 'https://picsum.photos/seed/spectre' . $productId . '/400/500';
}
