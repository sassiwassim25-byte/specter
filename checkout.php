<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

$confirmedId = (int) ($_GET['confirmed'] ?? 0);

if ($confirmedId > 0) {
    require_login();
    $page_title   = 'Order Confirmed';
    $current_page = 'orders';
    $extra_css    = ['assets/css/store.css'];
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="container">
      <div class="card checkout-success">
        <h1>Order Placed!</h1>
        <p class="text-muted">Thank you for your purchase.</p>
        <p style="color:var(--color-text);font-size:1.25rem;">Order #<?= (int) $confirmedId ?></p>
        <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px;">
          <a href="<?= e(base_url('orders.php')) ?>" class="btn btn-primary">View Orders</a>
          <a href="<?= e(base_url('store.php')) ?>" class="btn btn-secondary">Continue Shopping</a>
        </div>
      </div>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

require_login();

$items = get_cart_items();
$subtotal = cart_subtotal($items);

if (count($items) === 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . base_url('cart.php'));
    exit;
}

$errors = [];
$user = get_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token.';
    } else {
        $fullName = sanitize_input($_POST['full_name'] ?? '');
        $address1 = sanitize_input($_POST['address_line1'] ?? '');
        $city     = sanitize_input($_POST['city'] ?? '');
        $country  = sanitize_input($_POST['country'] ?? '');
        $postal   = sanitize_input($_POST['postal_code'] ?? '');

        if ($fullName === '' || $address1 === '' || $city === '' || $country === '' || $postal === '') {
            $errors['form'] = 'All shipping fields are required.';
        }

        $items = get_cart_items();
        if (count($items) === 0) {
            $errors['form'] = 'Your cart is empty.';
        }

        if (empty($errors)) {
            try {
                require_once __DIR__ . '/includes/db.php';
                $pdo = get_db();
                $userId = (int) $_SESSION['user_id'];

                $orderItems = [];
                foreach ($items as $item) {
                    $orderItems[] = [
                        'product_id' => (int) $item['product_id'],
                        'name'       => $item['name'],
                        'size'       => $item['size'],
                        'quantity'   => (int) $item['quantity'],
                        'price'      => (float) $item['price'],
                        'line_total' => round((float) $item['price'] * (int) $item['quantity'], 2),
                    ];
                }

                $shipping = implode("\n", [
                    'Name: ' . $fullName,
                    'Address: ' . $address1,
                    'City: ' . $city,
                    'Country: ' . $country,
                    'Postal: ' . $postal,
                ]);

                $stmt = $pdo->prepare(
                    'INSERT INTO orders (user_id, total_price, status, items_json, shipping_address)
                     VALUES (:user_id, :total_price, :status, :items_json, :shipping_address)'
                );
                $stmt->execute([
                    'user_id'          => $userId,
                    'total_price'      => cart_subtotal($items),
                    'status'           => 'confirmed',
                    'items_json'       => json_encode($orderItems, JSON_THROW_ON_ERROR),
                    'shipping_address' => $shipping,
                ]);

                $orderId = (int) $pdo->lastInsertId();
                clear_user_cart($userId);

                header('Location: ' . base_url('checkout.php?confirmed=' . $orderId));
                exit;
            } catch (Throwable $e) {
                error_log('Checkout: ' . $e->getMessage());
                $errors['form'] = 'Could not place order. Please try again.';
            }
        }
    }
}

$page_title   = 'Checkout';
$current_page = 'cart';
$extra_css    = ['assets/css/store.css'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Checkout</h1>
    <p class="text-muted">Review your order and enter shipping details.</p>
  </div>

  <div class="grid grid-2">
    <div class="card">
      <h2>Order Summary</h2>
      <?php foreach ($items as $item): ?>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--color-border);font-size:0.875rem;">
          <span><?= e($item['name']) ?> (<?= e($item['size']) ?>) × <?= (int) $item['quantity'] ?></span>
          <span>$<?= e(number_format((float) $item['price'] * (int) $item['quantity'], 2)) ?></span>
        </div>
      <?php endforeach; ?>
      <p style="margin-top:16px;font-weight:700;color:var(--color-accent);">
        Total: $<?= e(number_format($subtotal, 2)) ?>
      </p>
    </div>

    <div class="card">
      <h2>Shipping Address</h2>
      <?php if (!empty($errors['form'])): ?>
        <p class="form-error"><?= e($errors['form']) ?></p>
      <?php endif; ?>

      <form method="post" action="<?= e(base_url('checkout.php')) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" class="form-control"
                 value="<?= e($user['full_name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="address_line1">Address Line 1</label>
          <input type="text" id="address_line1" name="address_line1" class="form-control" required>
        </div>
        <div class="form-group">
          <label for="city">City</label>
          <input type="text" id="city" name="city" class="form-control" required>
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label for="country">Country</label>
            <input type="text" id="country" name="country" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="postal_code">Postal Code</label>
            <input type="text" id="postal_code" name="postal_code" class="form-control" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Place Order</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
