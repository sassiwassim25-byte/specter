<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$page_title   = 'Orders';
$current_page = 'orders';
$extra_css    = ['assets/css/store.css'];

$orders = [];
try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, total_price, status, items_json, order_date, shipping_address
         FROM orders WHERE user_id = :user_id ORDER BY order_date DESC'
    );
    $stmt->execute(['user_id' => (int) $_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Orders: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Your Orders</h1>
    <p class="text-muted">Order history and item details.</p>
  </div>

  <?php if (count($orders) === 0): ?>
    <div class="card" style="text-align:center;padding:48px;">
      <p class="text-muted">No orders yet.</p>
      <a href="<?= e(base_url('store.php')) ?>" class="btn btn-primary">Shop Now</a>
    </div>
  <?php else: ?>
    <div class="card" style="overflow-x:auto;">
      <table class="cart-table">
        <thead>
          <tr>
            <th>Order ID</th>
            <th>Date</th>
            <th>Total</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $order): ?>
            <tr>
              <td>#<?= (int) $order['id'] ?></td>
              <td><?= e(date('M j, Y', strtotime($order['order_date']))) ?></td>
              <td>$<?= e(number_format((float) $order['total_price'], 2)) ?></td>
              <td><span class="badge badge-accent status-badge"><?= e($order['status']) ?></span></td>
              <td>
                <button type="button" class="btn btn-secondary btn-sm btn-view-items" data-order="<?= (int) $order['id'] ?>">
                  View Items
                </button>
              </td>
            </tr>
            <tr class="order-items-row" id="order-items-<?= (int) $order['id'] ?>">
              <td colspan="5">
                <?php
                  $items = json_decode($order['items_json'], true);
                  if (is_array($items)):
                ?>
                  <ul style="list-style:none;">
                    <?php foreach ($items as $item): ?>
                      <li style="padding:4px 0;color:var(--color-text-muted);font-size:0.875rem;">
                        <?= e($item['name'] ?? 'Item') ?>
                        — Size <?= e($item['size'] ?? '') ?>
                        × <?= (int) ($item['quantity'] ?? 1) ?>
                        — $<?= e(number_format((float) ($item['line_total'] ?? 0), 2)) ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                  <p style="font-size:0.8125rem;color:var(--color-text-muted);margin-top:8px;white-space:pre-line;">
                    <?= e($order['shipping_address']) ?>
                  </p>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<script>
document.querySelectorAll('.btn-view-items').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var row = document.getElementById('order-items-' + btn.dataset.order);
    if (row) row.classList.toggle('is-open');
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
