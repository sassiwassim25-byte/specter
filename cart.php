<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

$page_title   = 'Cart';
$current_page = 'cart';
$extra_css    = ['assets/css/store.css'];
$extra_js     = ['assets/js/cart.js'];

$items = get_cart_items();
$subtotal = cart_subtotal($items);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Your Cart</h1>
    <p class="text-muted"><?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?></p>
  </div>

  <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" id="api-cart" value="<?= e(base_url('api/cart-actions.php')) ?>">

  <?php if (count($items) === 0): ?>
    <div class="card" style="text-align:center;padding:48px;">
      <p class="text-muted">Your cart is empty.</p>
      <a href="<?= e(base_url('store.php')) ?>" class="btn btn-primary">Shop Spectre Gear</a>
    </div>
  <?php else: ?>
    <div class="card" style="overflow-x:auto;">
      <table class="cart-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Size</th>
            <th>Qty</th>
            <th>Price</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $item): ?>
            <?php $line = (float) $item['price'] * (int) $item['quantity']; ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:12px;">
                  <img
                    src="<?= e(product_image_url((int) $item['product_id'])) ?>"
                    alt=""
                    class="cart-item-img"
                  >
                  <span><?= e($item['name']) ?></span>
                </div>
              </td>
              <td><?= e($item['size']) ?></td>
              <td>
                <input
                  type="number"
                  class="form-control cart-qty"
                  value="<?= (int) $item['quantity'] ?>"
                  min="1"
                  max="10"
                  data-cart-id="<?= $item['cart_id'] ? (int) $item['cart_id'] : '' ?>"
                  data-product-id="<?= (int) $item['product_id'] ?>"
                  data-size="<?= e($item['size']) ?>"
                >
              </td>
              <td>$<?= e(number_format($line, 2)) ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-secondary btn-sm btn-remove-item"
                  data-cart-id="<?= $item['cart_id'] ? (int) $item['cart_id'] : '' ?>"
                  data-product-id="<?= (int) $item['product_id'] ?>"
                  data-size="<?= e($item['size']) ?>"
                >Remove</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="cart-summary">
      <div class="cart-summary__row">
        <span>Subtotal</span>
        <span class="cart-summary__total">$<?= e(number_format($subtotal, 2)) ?></span>
      </div>
      <a href="<?= e(base_url('checkout.php')) ?>" class="btn btn-primary" style="width:100%;">Proceed to Checkout</a>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
