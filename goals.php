<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$errors = [];

$skillGoals = [
    'Handstand',
    'Front Lever',
    'Planche',
    'Muscle-Up',
    'Human Flag',
    'One Arm Pull-Up',
];

$fitnessGoals = [
    'Build Muscle',
    'Lose Fat',
    'Increase Strength',
    'Improve Endurance',
    'Improve Mobility',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Invalid security token. Please try again.';
    } else {
        $selectedSkills = $_POST['skill_goals'] ?? [];
        $selectedFitness = $_POST['fitness_goals'] ?? [];

        if (!is_array($selectedSkills)) {
            $selectedSkills = [];
        }
        if (!is_array($selectedFitness)) {
            $selectedFitness = [];
        }

        $selectedSkills = array_map('sanitize_input', $selectedSkills);
        $selectedFitness = array_map('sanitize_input', $selectedFitness);

        $validSkills = array_filter($selectedSkills, fn($g) => in_array($g, $skillGoals, true));
        $validFitness = array_filter($selectedFitness, fn($g) => in_array($g, $fitnessGoals, true));

        if (count($validSkills) === 0 && count($validFitness) === 0) {
            $errors['form'] = 'Select at least one skill or fitness goal.';
        } else {
            try {
                require_once __DIR__ . '/includes/db.php';
                $pdo = get_db();
                $userId = (int) $_SESSION['user_id'];

                $pdo->beginTransaction();

                $delete = $pdo->prepare('DELETE FROM goals WHERE user_id = :user_id');
                $delete->execute(['user_id' => $userId]);

                $insert = $pdo->prepare(
                    'INSERT INTO goals (user_id, goal_type, goal_name) VALUES (:user_id, :goal_type, :goal_name)'
                );

                foreach ($validSkills as $goal) {
                    $insert->execute([
                        'user_id'   => $userId,
                        'goal_type' => 'skill',
                        'goal_name' => $goal,
                    ]);
                }

                foreach ($validFitness as $goal) {
                    $insert->execute([
                        'user_id'   => $userId,
                        'goal_type' => 'fitness',
                        'goal_name' => $goal,
                    ]);
                }

                $pdo->commit();

                header('Location: ' . base_url('dashboard.php'));
                exit;
            } catch (Throwable $e) {
                if (isset($pdo) && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Goals save error: ' . $e->getMessage());
                $errors['form'] = 'Could not save goals. Please try again.';
            }
        }
    }
}

$page_title   = 'Your Goals';
$current_page = 'goals';
$body_class   = 'page-goals';
$extra_css    = ['assets/css/auth.css'];

require_once __DIR__ . '/includes/header.php';
$user = get_user();
?>

<div class="container goals-page">
  <div class="section__title">
    <h1>Set Your Goals</h1>
    <p class="text-muted">
      <?php if ($user && $user['body_type']): ?>
        Training for your <span class="badge badge-<?= e($user['body_type']) ?>"><?= e(ucfirst($user['body_type'])) ?></span> profile — choose what you want to achieve.
      <?php else: ?>
        Choose the skills and fitness outcomes you want to pursue.
      <?php endif; ?>
    </p>
  </div>

  <?php if (!empty($errors['form'])): ?>
    <p class="form-error" role="alert"><?= e($errors['form']) ?></p>
  <?php endif; ?>

  <form method="post" action="<?= e(base_url('goals.php')) ?>" id="goals-form">
    <?= csrf_field() ?>

    <section class="goals-section card">
      <h2>Skill Goals</h2>
      <p class="text-muted">Select all skills you want to progress toward.</p>
      <div class="checkbox-group">
        <?php foreach ($skillGoals as $goal): ?>
          <label class="checkbox-item">
            <input type="checkbox" name="skill_goals[]" value="<?= e($goal) ?>">
            <span><?= e($goal) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="goals-section card">
      <h2>Fitness Goals</h2>
      <p class="text-muted">Select all fitness outcomes that matter to you.</p>
      <div class="checkbox-group">
        <?php foreach ($fitnessGoals as $goal): ?>
          <label class="checkbox-item">
            <input type="checkbox" name="fitness_goals[]" value="<?= e($goal) ?>">
            <span><?= e($goal) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </section>

    <button type="submit" class="btn btn-primary" style="width:100%;">Save Goals &amp; Go to Dashboard</button>
  </form>
</div>

<script>
(function () {
  var form = document.getElementById('goals-form');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    var checked = form.querySelectorAll('input[type="checkbox"]:checked');
    if (checked.length === 0) {
      e.preventDefault();
      showToast('Select at least one goal to continue.', 'error');
    }
  });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
