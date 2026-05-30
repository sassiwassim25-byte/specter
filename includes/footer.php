<?php
/**
 * Spectre — Page footer (closes main, site footer, toast container, body)
 */

declare(strict_types=1);

$base = get_base_path();
$year = date('Y');
?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer__grid">
      <div>
        <p class="footer__brand"><span>Spectre</span></p>
        <p class="text-muted">
          Personalized calisthenics training — body type assessment, custom workouts,
          skill progression, and performance gear.
        </p>
        <p class="footer__tagline">Train Smarter. Move Better.</p>
        <div class="footer__social" aria-label="Social media">
          <a href="#" class="footer__social-link" aria-label="Instagram">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
          </a>
          <a href="#" class="footer__social-link" aria-label="YouTube">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
          </a>
          <a href="#" class="footer__social-link" aria-label="Twitter / X">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
          </a>
        </div>
      </div>
      <div>
        <p class="footer__heading">Training</p>
        <a href="<?= e(base_url('assessment.php')) ?>" class="footer__link">Body Type Quiz</a>
        <a href="<?= e(base_url('exercises.php')) ?>" class="footer__link">Exercise Library</a>
        <a href="<?= e(base_url('calculators.php')) ?>" class="footer__link">Calculators</a>
        <a href="<?= e(base_url('skills.php')) ?>" class="footer__link">Skill Progression</a>
      </div>
      <div>
        <p class="footer__heading">Shop</p>
        <a href="<?= e(base_url('store.php')) ?>" class="footer__link">Store</a>
        <a href="<?= e(base_url('cart.php')) ?>" class="footer__link">Cart</a>
        <a href="<?= e(base_url('login.php')) ?>" class="footer__link">Account</a>
      </div>
    </div>
    <div class="footer__bottom">
      &copy; <?= (int) $year ?> Spectre. All rights reserved.
    </div>
  </div>
</footer>

<?php $extra_js = $extra_js ?? []; ?>
<?php foreach ($extra_js as $js_file): ?>
  <?php
    $jsSrc = (str_starts_with($js_file, 'http://') || str_starts_with($js_file, 'https://'))
      ? $js_file
      : asset_url($js_file);
  ?>
  <script src="<?= e($jsSrc) ?>"></script>
<?php endforeach; ?>

<div class="toast-container" id="toast-container" aria-live="polite" aria-atomic="true"></div>

<script>
/**
 * Global fetch helper — parses JSON, handles HTTP errors, shows toast.
 * Returns { ok, json, status }.
 */
async function spectreFetch(url, options) {
  options = options || {};
  try {
    var res = await fetch(url, options);
    var json;
    try {
      json = await res.json();
    } catch (parseErr) {
      json = { success: false, message: 'Invalid server response.' };
    }
    if (!res.ok || json.success === false) {
      var msg = json.message || ('Request failed (' + res.status + ').');
      showToast(msg, 'error');
      return { ok: false, json: json, status: res.status };
    }
    return { ok: true, json: json, status: res.status };
  } catch (err) {
    showToast('Network error. Please try again.', 'error');
    return { ok: false, json: { success: false, message: 'Network error.' }, status: 0 };
  }
}

/**
 * Global toast helper — use showToast(message, type) from any page script.
 * type: 'info' | 'success' | 'error'
 */
function showToast(message, type) {
  type = type || 'info';
  var container = document.getElementById('toast-container');
  if (!container) return;

  var toast = document.createElement('div');
  toast.className = 'toast';
  if (type === 'error') toast.classList.add('toast--error');
  if (type === 'success') toast.classList.add('toast--success');
  toast.textContent = message;
  container.appendChild(toast);

  setTimeout(function () {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.3s ease';
    setTimeout(function () { toast.remove(); }, 300);
  }, 4000);
}
</script>

</body>
</html>
