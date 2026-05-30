<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: ' . base_url('dashboard.php'));
    exit;
}

$errors = [];
$old = [
    'full_name' => '',
    'username'  => '',
    'email'     => '',
    'age'       => '',
    'gender'    => '',
    'height_cm' => '',
    'weight_kg' => '',
];

$bodyType = $_SESSION['body_type'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        $old['full_name'] = sanitize_input($_POST['full_name'] ?? '');
        $old['username']  = sanitize_input($_POST['username'] ?? '');
        $old['email']     = sanitize_input($_POST['email'] ?? '');
        $old['age']       = sanitize_input($_POST['age'] ?? '');
        $old['gender']    = sanitize_input($_POST['gender'] ?? '');
        $old['height_cm'] = sanitize_input($_POST['height_cm'] ?? '');
        $old['weight_kg'] = sanitize_input($_POST['weight_kg'] ?? '');
        $password         = $_POST['password'] ?? '';
        $passwordConfirm  = $_POST['password_confirm'] ?? '';
        $bodyType         = sanitize_input($_POST['body_type'] ?? $bodyType);

        if ($old['full_name'] === '' || mb_strlen($old['full_name']) < 2) {
            $errors['full_name'] = 'Full name is required (min 2 characters).';
        }

        if ($old['username'] === '' || !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $old['username'])) {
            $errors['username'] = 'Username must be 3–50 characters (letters, numbers, underscore).';
        }

        if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'A valid email address is required.';
        }

        if ($old['age'] === '' || !ctype_digit($old['age']) || (int) $old['age'] < 13 || (int) $old['age'] > 100) {
            $errors['age'] = 'Enter a valid age (13–100).';
        }

        $allowedGender = ['male', 'female', 'other', 'prefer_not_to_say'];
        if (!in_array($old['gender'], $allowedGender, true)) {
            $errors['gender'] = 'Please select a gender.';
        }

        if ($old['height_cm'] === '' || !is_numeric($old['height_cm']) || (float) $old['height_cm'] < 100 || (float) $old['height_cm'] > 250) {
            $errors['height_cm'] = 'Enter height in cm (100–250).';
        }

        if ($old['weight_kg'] === '' || !is_numeric($old['weight_kg']) || (float) $old['weight_kg'] < 30 || (float) $old['weight_kg'] > 300) {
            $errors['weight_kg'] = 'Enter weight in kg (30–300).';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        $allowedBody = ['ectomorph', 'mesomorph', 'endomorph'];
        if (!in_array($bodyType, $allowedBody, true)) {
            $errors['body_type'] = 'Complete the body type assessment first.';
        }

        if (empty($errors)) {
            try {
                require_once __DIR__ . '/includes/db.php';
                $pdo = get_db();

                $check = $pdo->prepare(
                    'SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1'
                );
                $check->execute([
                    'username' => $old['username'],
                    'email'    => $old['email'],
                ]);

                if ($check->fetch()) {
                    $errors['form'] = 'Username or email is already registered.';
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $insert = $pdo->prepare(
                        'INSERT INTO users (username, email, password_hash, full_name, age, gender,
                         height_cm, weight_kg, body_type, level)
                         VALUES (:username, :email, :password_hash, :full_name, :age, :gender,
                         :height_cm, :weight_kg, :body_type, :level)'
                    );
                    $insert->execute([
                        'username'      => $old['username'],
                        'email'         => $old['email'],
                        'password_hash' => $hash,
                        'full_name'     => $old['full_name'],
                        'age'           => (int) $old['age'],
                        'gender'        => $old['gender'],
                        'height_cm'     => (float) $old['height_cm'],
                        'weight_kg'     => (float) $old['weight_kg'],
                        'body_type'     => $bodyType,
                        'level'         => 'beginner',
                    ]);

                    $userId = (int) $pdo->lastInsertId();
                    login_user($userId, $old['username']);
                    unset($_SESSION['body_type'], $_SESSION['assessment_completed']);

                    header('Location: ' . base_url('goals.php'));
                    exit;
                }
            } catch (Throwable $e) {
                error_log('Register error: ' . $e->getMessage());
                $errors['form'] = 'Registration failed. Check database configuration.';
            }
        }
    }
}

$page_title   = 'Register';
$current_page = '';
$body_class   = 'page-auth';
$extra_css    = ['assets/css/auth.css'];
$extra_js     = ['assets/js/animations.js'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-page">
  <div class="card auth-card">
    <h1>Create Account</h1>
    <p class="auth-card__subtitle text-muted">
      <?php if ($bodyType): ?>
        Body type detected: <span class="badge badge-<?= e($bodyType) ?>"><?= e(ucfirst($bodyType)) ?></span>
      <?php else: ?>
        <a href="<?= e(base_url('assessment.php')) ?>">Take the assessment</a> to personalize your plan.
      <?php endif; ?>
    </p>

    <?php if (!empty($errors['form'])): ?>
      <p class="form-error" role="alert"><?= e($errors['form']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('register.php')) ?>" novalidate id="register-form">
      <?= csrf_field() ?>
      <input type="hidden" name="body_type" value="<?= e($bodyType) ?>">

      <div class="form-group">
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" class="form-control"
               value="<?= e($old['full_name']) ?>" required autocomplete="name">
        <?php if (!empty($errors['full_name'])): ?>
          <p class="form-error"><?= e($errors['full_name']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control"
               value="<?= e($old['username']) ?>" required autocomplete="username"
               pattern="[a-zA-Z0-9_]{3,50}">
        <?php if (!empty($errors['username'])): ?>
          <p class="form-error"><?= e($errors['username']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control"
               value="<?= e($old['email']) ?>" required autocomplete="email">
        <?php if (!empty($errors['email'])): ?>
          <p class="form-error"><?= e($errors['email']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               required autocomplete="new-password" minlength="8">
        <?php if (!empty($errors['password'])): ?>
          <p class="form-error"><?= e($errors['password']) ?></p>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label for="password_confirm">Confirm Password</label>
        <input type="password" id="password_confirm" name="password_confirm" class="form-control"
               required autocomplete="new-password">
        <?php if (!empty($errors['password_confirm'])): ?>
          <p class="form-error"><?= e($errors['password_confirm']) ?></p>
        <?php endif; ?>
      </div>

      <div class="grid grid-2">
        <div class="form-group">
          <label for="age">Age</label>
          <input type="number" id="age" name="age" class="form-control"
                 value="<?= e($old['age']) ?>" min="13" max="100" required>
          <?php if (!empty($errors['age'])): ?>
            <p class="form-error"><?= e($errors['age']) ?></p>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label for="gender">Gender</label>
          <select id="gender" name="gender" class="form-control" required>
            <option value="">Select…</option>
            <option value="male" <?= $old['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
            <option value="other" <?= $old['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
            <option value="prefer_not_to_say" <?= $old['gender'] === 'prefer_not_to_say' ? 'selected' : '' ?>>Prefer not to say</option>
          </select>
          <?php if (!empty($errors['gender'])): ?>
            <p class="form-error"><?= e($errors['gender']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid grid-2">
        <div class="form-group">
          <label for="height_cm">Height (cm)</label>
          <input type="number" id="height_cm" name="height_cm" class="form-control"
                 value="<?= e($old['height_cm']) ?>" min="100" max="250" step="0.1" required>
          <?php if (!empty($errors['height_cm'])): ?>
            <p class="form-error"><?= e($errors['height_cm']) ?></p>
          <?php endif; ?>
        </div>
        <div class="form-group">
          <label for="weight_kg">Weight (kg)</label>
          <input type="number" id="weight_kg" name="weight_kg" class="form-control"
                 value="<?= e($old['weight_kg']) ?>" min="30" max="300" step="0.1" required>
          <?php if (!empty($errors['weight_kg'])): ?>
            <p class="form-error"><?= e($errors['weight_kg']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <?php if (!empty($errors['body_type'])): ?>
        <p class="form-error"><?= e($errors['body_type']) ?></p>
      <?php endif; ?>

      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">Create Account</button>
    </form>

    <p class="auth-card__footer">
      Already have an account? <a href="<?= e(base_url('login.php')) ?>">Log in</a>
    </p>
  </div>
</div>

<script>
(function () {
  var form = document.getElementById('register-form');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    var pw = document.getElementById('password');
    var pwc = document.getElementById('password_confirm');
    if (pw && pwc && pw.value !== pwc.value) {
      e.preventDefault();
      showToast('Passwords do not match.', 'error');
    }
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
