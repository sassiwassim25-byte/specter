<?php
/**
 * Spectre — Main navigation
 * Active state derived from $_SERVER['PHP_SELF'].
 */

declare(strict_types=1);

$logged_in = is_logged_in();
$username  = $_SESSION['username'] ?? '';

$nav_links = [
    ['label' => 'Home',        'url' => 'index.php'],
    ['label' => 'Exercises',   'url' => 'exercises.php'],
    ['label' => 'Calculators', 'url' => 'calculators.php'],
    ['label' => 'Store',       'url' => 'store.php'],
];

if ($logged_in) {
    $auth_links = [
        ['label' => 'Dashboard',  'url' => 'dashboard.php'],
        ['label' => 'Workouts',   'url' => 'workouts.php'],
        ['label' => 'Skills',     'url' => 'skills.php'],
        ['label' => 'Progress',   'url' => 'progress.php'],
    ];
    $nav_links = array_merge(
        [$nav_links[0]],
        $auth_links,
        array_slice($nav_links, 1)
    );
}
?>
<header class="site-header">
  <div class="container">
    <nav class="navbar" aria-label="Main navigation">
      <a href="<?= e(base_url('index.php')) ?>" class="navbar__brand">
        <span>Spectre</span>
      </a>

      <button
        type="button"
        class="navbar__toggle"
        id="navbar-toggle"
        aria-expanded="false"
        aria-controls="navbar-menu"
        aria-label="Toggle navigation menu"
      >
        <span></span>
        <span></span>
        <span></span>
      </button>

      <div class="navbar__menu" id="navbar-menu">
        <?php foreach ($nav_links as $link): ?>
          <?php
            $isActive = nav_is_active($link['url']);
            $activeClass = $isActive ? ' is-active' : '';
          ?>
          <a
            href="<?= e(base_url($link['url'])) ?>"
            class="navbar__link<?= $activeClass ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
          >
            <?= e($link['label']) ?>
          </a>
        <?php endforeach; ?>

        <div class="navbar__actions">
          <?php if ($logged_in): ?>
            <span class="navbar__username"><?= e($username) ?></span>
            <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-secondary btn-sm">Logout</a>
          <?php else: ?>
            <a href="<?= e(base_url('login.php')) ?>" class="btn btn-secondary btn-sm">Login</a>
            <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-sm">Register</a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
  </div>
</header>
<script>
(function () {
  const toggle = document.getElementById('navbar-toggle');
  const menu = document.getElementById('navbar-menu');
  if (!toggle || !menu) return;

  toggle.addEventListener('click', function () {
    const open = menu.classList.toggle('is-open');
    toggle.classList.toggle('is-active', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  document.addEventListener('click', function (e) {
    if (window.innerWidth >= 768) return;
    if (!toggle.contains(e.target) && !menu.contains(e.target)) {
      menu.classList.remove('is-open');
      toggle.classList.remove('is-active');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth >= 768) {
      menu.classList.remove('is-open');
      toggle.classList.remove('is-active');
      toggle.setAttribute('aria-expanded', 'false');
    }
  });
})();
</script>
