<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/cart.php';

$productId = (int) ($_GET['id'] ?? 0);
if ($productId <= 0) {
    header('Location: ' . base_url('store.php'));
    exit;
}

$product = null;
try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $stmt = $pdo->prepare(
        'SELECT id, name, description, price, category, sizes_available, stock FROM products WHERE id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $productId]);
    $product = $stmt->fetch();
} catch (Throwable $e) {
    error_log('Product page: ' . $e->getMessage());
}

if (!$product) {
    header('Location: ' . base_url('store.php'));
    exit;
}

$sizes = json_decode($product['sizes_available'], true);
if (!is_array($sizes)) {
    $sizes = ['S', 'M', 'L', 'XL'];
}

$page_title   = $product['name'];
$current_page = 'store';
$extra_css    = ['assets/css/store.css'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <p style="margin-bottom:16px;"><a href="<?= e(base_url('store.php')) ?>">&larr; Back to Store</a></p>

  <div class="product-detail">
    <div>
      <img
        src="<?= e(product_image_url((int) $product['id'])) ?>"
        alt="<?= e($product['name']) ?>"
        class="product-detail__img"
      >
    </div>
    <div>
      <span class="badge badge-accent"><?= e(ucfirst($product['category'])) ?></span>
      <h1><?= e($product['name']) ?></h1>
      <p class="product-detail__price">$<?= e(number_format((float) $product['price'], 2)) ?></p>
      <p class="text-muted"><?= e($product['description']) ?></p>

      <form id="add-cart-form" style="margin-top:24px;">
        <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" id="api-cart" value="<?= e(base_url('api/cart-actions.php')) ?>">
        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

        <div class="form-group">
          <label for="size">Size</label>
          <select id="size" name="size" class="form-control" required>
            <?php foreach ($sizes as $size): ?>
              <option value="<?= e($size) ?>"><?= e($size) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="quantity">Quantity</label>
          <input type="number" id="quantity" name="quantity" class="form-control" value="1" min="1" max="10" required>
        </div>

        <button type="submit" class="btn btn-primary">Add to Cart</button>
        <button type="button" class="btn btn-secondary" id="btn-size-guide">Size Guide</button>
      </form>
    </div>
  </div>
</div>

<div class="modal-overlay" id="size-guide-modal">
  <div class="modal">
    <button type="button" class="modal__close" id="size-guide-close" aria-label="Close">&times;</button>
    <h2 class="modal__title">Size Guide</h2>
    <table class="size-guide-table">
      <thead>
        <tr><th>Size</th><th>Chest (cm)</th><th>Waist (cm)</th></tr>
      </thead>
      <tbody>
        <tr><td>XS</td><td>81–86</td><td>66–71</td></tr>
        <tr><td>S</td><td>86–91</td><td>71–76</td></tr>
        <tr><td>M</td><td>91–99</td><td>76–81</td></tr>
        <tr><td>L</td><td>99–107</td><td>81–89</td></tr>
        <tr><td>XL</td><td>107–115</td><td>89–97</td></tr>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var form = document.getElementById('add-cart-form');
  var modal = document.getElementById('size-guide-modal');
  document.getElementById('btn-size-guide')?.addEventListener('click', function () {
    modal.classList.add('is-open');
  });
  document.getElementById('size-guide-close')?.addEventListener('click', function () {
    modal.classList.remove('is-open');
  });
  modal?.addEventListener('click', function (e) {
    if (e.target === modal) modal.classList.remove('is-open');
  });

  form?.addEventListener('submit', async function (e) {
    e.preventDefault();
    var result = await spectreFetch(document.getElementById('api-cart').value, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        csrf_token: document.getElementById('csrf-token').value,
        action: 'add',
        product_id: parseInt(form.product_id.value, 10),
        size: form.size.value,
        quantity: parseInt(form.quantity.value, 10)
      })
    });
    if (result.ok) {
      showToast('Added to cart.', 'success');
      setTimeout(function () {
        window.location.href = <?= json_encode(base_url('cart.php')) ?>;
      }, 800);
    }
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
