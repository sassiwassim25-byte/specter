<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

$page_title   = 'Store';
$current_page = 'store';
$extra_css    = ['assets/css/store.css'];
$extra_js     = ['assets/js/store.js'];

$products = [];
try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT id, name, description, price, category, stock FROM products ORDER BY category, name'
    );
    $products = $stmt->fetchAll();
} catch (Throwable $e) {
    error_log('Store: ' . $e->getMessage());
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Spectre Store</h1>
    <p class="text-muted">Performance apparel for calisthenics athletes.</p>
  </div>

  <div class="store-tabs">
    <button type="button" class="store-tab is-active" data-category="">All</button>
    <button type="button" class="store-tab" data-category="tshirt">T-Shirts</button>
    <button type="button" class="store-tab" data-category="compression">Compression</button>
    <button type="button" class="store-tab" data-category="shorts">Shorts</button>
    <button type="button" class="store-tab" data-category="sweatpants">Sweatpants</button>
  </div>

  <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" id="api-cart" value="<?= e(base_url('api/cart-actions.php')) ?>">

  <div class="store-grid">
    <?php foreach ($products as $product): ?>
      <article class="card product-card" data-category="<?= e($product['category']) ?>">
        <a href="<?= e(base_url('product.php?id=' . (int) $product['id'])) ?>">
          <img
            src="<?= e(product_image_url((int) $product['id'])) ?>"
            alt="<?= e($product['name']) ?>"
            class="product-card__img"
            loading="lazy"
          >
        </a>
        <div class="product-card__body">
          <a href="<?= e(base_url('product.php?id=' . (int) $product['id'])) ?>" class="product-card__name">
            <?= e($product['name']) ?>
          </a>
          <p class="product-card__price">$<?= e(number_format((float) $product['price'], 2)) ?></p>
          <button
            type="button"
            class="btn btn-primary btn-sm btn-add-cart-quick"
            data-id="<?= (int) $product['id'] ?>"
            data-size="M"
            style="width:100%;margin-top:auto;"
          >Add to Cart</button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<script>
(function () {
  var csrf = document.getElementById('csrf-token').value;
  var api = document.getElementById('api-cart').value;
  document.querySelectorAll('.btn-add-cart-quick').forEach(function (btn) {
    btn.addEventListener('click', async function (e) {
      e.preventDefault();
      try {
        var result = await spectreFetch(api, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            csrf_token: csrf,
            action: 'add',
            product_id: parseInt(btn.dataset.id, 10),
            size: btn.dataset.size,
            quantity: 1
          })
        });
        if (result.ok) showToast('Added to cart.', 'success');
      } catch (err) {
        showToast('Network error.', 'error');
      }
    });
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
