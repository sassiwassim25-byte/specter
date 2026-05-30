<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

try_remember_login();
if (is_logged_in()) {
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        $email    = sanitize_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        if (empty($errors)) {
            try {
                require_once __DIR__ . '/includes/db.php';
                $pdo = get_db();
                $stmt = $pdo->prepare(
                    'SELECT id, username, email, password_hash FROM users WHERE email = :email LIMIT 1'
                );
                $stmt->execute(['email' => $email]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    login_user((int) $user['id'], $user['username']);

                    require_once __DIR__ . '/includes/cart.php';
                    merge_guest_cart_into_db((int) $user['id']);

                    if ($remember) {
                        set_remember_cookie((int) $user['id'], $user['email']);
                    } else {
                        clear_remember_cookie();
                    }

                    header('Location: ' . base_url('dashboard.php'));
                    exit;
                }

                $errors['form'] = 'Invalid email or password.';
            } catch (Throwable $e) {
                error_log('Login error: ' . $e->getMessage());
                $errors['form'] = 'Login failed. Check database configuration.';
            }
        }
    }
}

$page_title   = 'Login';
$current_page = '';
$body_class   = 'page-auth';
$extra_css    = ['assets/css/auth.css'];
$extra_js     = ['assets/js/animations.js'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="card auth-card">
    <h1>Welcome Back</h1>
    <p class="auth-card__subtitle text-muted">Log in to your Spectre training hub.</p>

    <?php if (!empty($errors['form'])): ?>
      <p class="form-error" role="alert"><?= e($errors['form']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('login.php')) ?>" novalidate id="login-form">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control"
               value="<?= e($email) ?>" required autocomplete="email">
        <?php if (!empty($errors['email'])): ?>
          <p class="form-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               required autocomplete="current-password">
        <?php if (!empty($errors['password'])): ?>
          <p class="form-error"><?= e($errors['password']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group" style="display:flex;align-items:center;gap:8px;">
        <input type="checkbox" id="remember" name="remember" value="1">
        <label for="remember" style="margin:0;font-weight:400;">Remember me for 30 days</label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;">Log In</button>
    </form>

    <p class="auth-card__footer">
      New to Spectre? <a href="<?= e(base_url('register.php')) ?>">Create an account</a>
      · <a href="<?= e(base_url('assessment.php')) ?>">Take assessment</a>
    </p>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
