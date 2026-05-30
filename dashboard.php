<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

require_once __DIR__ . '/includes/skills-data.php';
require_once __DIR__ . '/includes/workout-helper.php';

$page_title   = 'Dashboard';
$current_page = 'dashboard';
$extra_css    = ['assets/css/dashboard.css'];

$user = get_user();
$streak = 0;
$recentWorkouts = [];
$chartLabels = [];
$chartValues = [];
$chartMetric = '';
$skillStatuses = [];
$recommendation = get_body_type_recommendation($user['body_type'] ?? '');

try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    $dateStmt = $pdo->prepare(
        'SELECT DISTINCT workout_date FROM workouts WHERE user_id = :user_id ORDER BY workout_date DESC'
    );
    $dateStmt->execute(['user_id' => $userId]);
    $dates = array_column($dateStmt->fetchAll(), 'workout_date');
    $streak = calculate_workout_streak($dates);

    $workoutStmt = $pdo->prepare(
        'SELECT id, title, workout_type, workout_date, created_at
         FROM workouts WHERE user_id = :user_id
         ORDER BY created_at DESC LIMIT 5'
    );
    $workoutStmt->execute(['user_id' => $userId]);
    $recentWorkouts = $workoutStmt->fetchAll();

    $metricStmt = $pdo->prepare(
        'SELECT metric_name, metric_type, unit
         FROM progress WHERE user_id = :user_id
         ORDER BY recorded_date DESC, id DESC LIMIT 1'
    );
    $metricStmt->execute(['user_id' => $userId]);
    $latestMetric = $metricStmt->fetch();

    if ($latestMetric) {
        $chartMetric = $latestMetric['metric_name'];
        $historyStmt = $pdo->prepare(
            'SELECT recorded_date, value FROM progress
             WHERE user_id = :user_id AND metric_name = :metric_name
               AND recorded_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             ORDER BY recorded_date ASC'
        );
        $historyStmt->execute([
            'user_id'     => $userId,
            'metric_name' => $chartMetric,
        ]);
        foreach ($historyStmt->fetchAll() as $row) {
            $chartLabels[] = $row['recorded_date'];
            $chartValues[] = (float) $row['value'];
        }
    }

    $goalStmt = $pdo->prepare(
        "SELECT goal_name FROM goals
         WHERE user_id = :user_id AND goal_type = 'skill'
         ORDER BY goal_name"
    );
    $goalStmt->execute(['user_id' => $userId]);
    $skillGoals = array_column($goalStmt->fetchAll(), 'goal_name');

    $definitions = get_skill_definitions();
    if (count($skillGoals) === 0) {
        $skillGoals = array_keys($definitions);
    }

    foreach ($skillGoals as $skillName) {
        if (!isset($definitions[$skillName])) {
            continue;
        }
        $stages = $definitions[$skillName];
        $total = count($stages);

        $progStmt = $pdo->prepare(
            'SELECT current_stage, stages_json FROM skill_progressions
             WHERE user_id = :user_id AND skill_name = :skill_name LIMIT 1'
        );
        $progStmt->execute(['user_id' => $userId, 'skill_name' => $skillName]);
        $prog = $progStmt->fetch();

        $completedCount = 0;
        $currentLabel = $stages[0] ?? '—';

        if ($prog) {
            $parsed = parse_skill_progression($prog);
            $completedCount = count($parsed['completed']);
            $idx = min((int) $parsed['current_stage'], $total - 1);
            $currentLabel = $stages[$idx] ?? $stages[0];
            if ($completedCount >= $total) {
                $currentLabel = 'Complete';
            }
        }

        $skillStatuses[] = [
            'name'       => $skillName,
            'current'    => $currentLabel,
            'completed'  => $completedCount,
            'total'      => $total,
            'percent'    => $total > 0 ? round(($completedCount / $total) * 100) : 0,
        ];
    }
} catch (Throwable $e) {
    error_log('Dashboard: ' . $e->getMessage());
}

$extra_js = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    'assets/js/animations.js',
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Welcome, <?= e($user['full_name'] ?? $user['username'] ?? 'Athlete') ?></h1>
    <p class="text-muted">Your personalized training command center.</p>
  </div>

  <div class="dashboard-stats">
    <div class="stat-card">
      <p class="stat-card__label">Body Type</p>
      <p class="stat-card__value">
        <?php if (!empty($user['body_type'])): ?>
          <span class="badge badge-<?= e($user['body_type']) ?>"><?= e(ucfirst($user['body_type'])) ?></span>
        <?php else: ?>
          —
        <?php endif; ?>
      </p>
    </div>
    <div class="stat-card">
      <p class="stat-card__label">Weight</p>
      <p class="stat-card__value"><?= $user['weight_kg'] ? e((string) $user['weight_kg']) . ' kg' : '—' ?></p>
    </div>
    <div class="stat-card">
      <p class="stat-card__label">Level</p>
      <p class="stat-card__value"><?= e(ucfirst($user['level'] ?? 'beginner')) ?></p>
    </div>
    <div class="stat-card">
      <p class="stat-card__label">Streak</p>
      <p class="stat-card__value text-accent"><?= (int) $streak ?> days</p>
    </div>
  </div>

  <article class="card recommendation-card">
    <h2>Today&apos;s Recommendation</h2>
    <p><?= e($recommendation) ?></p>
  </article>

  <div class="quick-links" style="margin-bottom:var(--space-4);">
    <a href="<?= e(base_url('workouts.php')) ?>" class="btn btn-primary">Generate Workout</a>
    <a href="<?= e(base_url('progress.php')) ?>" class="btn btn-secondary">Log Progress</a>
    <a href="<?= e(base_url('exercises.php')) ?>" class="btn btn-secondary">Exercise Library</a>
    <a href="<?= e(base_url('store.php')) ?>" class="btn btn-secondary">Store</a>
  </div>

  <div class="dashboard-grid">
    <article class="card">
      <h2>Recent Workouts</h2>
      <?php if (count($recentWorkouts) > 0): ?>
        <?php foreach ($recentWorkouts as $w): ?>
          <div class="workout-list-item">
            <p class="workout-list-item__title"><?= e($w['title']) ?></p>
            <p class="text-muted" style="margin:0;font-size:0.875rem;">
              <?= e(ucfirst($w['workout_type'])) ?> · <?= e($w['workout_date']) ?>
            </p>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="text-muted">No saved workouts yet.</p>
        <a href="<?= e(base_url('workouts.php')) ?>" class="btn btn-primary btn-sm">Generate Plan</a>
      <?php endif; ?>
    </article>

    <article class="card">
      <h2>Progress Snapshot</h2>
      <?php if ($chartMetric && count($chartValues) > 0): ?>
        <p class="text-muted" style="font-size:0.875rem;"><?= e($chartMetric) ?> — last 30 days</p>
        <div class="chart-wrap">
          <canvas id="dashboard-chart"></canvas>
        </div>
      <?php else: ?>
        <p class="text-muted">Log progress to see your trend chart.</p>
        <a href="<?= e(base_url('progress.php')) ?>" class="btn btn-secondary btn-sm">Log Progress</a>
      <?php endif; ?>
    </article>

    <article class="card dashboard-grid__wide">
      <h2>Skill Status</h2>
      <?php if (count($skillStatuses) > 0): ?>
        <div class="skill-mini-grid grid grid-3">
          <?php foreach ($skillStatuses as $skill): ?>
            <div class="skill-mini">
              <p class="skill-mini__name"><?= e($skill['name']) ?></p>
              <div class="skill-mini__bar">
                <div class="skill-mini__fill" style="width:<?= (int) $skill['percent'] ?>%"></div>
              </div>
              <p class="skill-mini__stage">
                <?= (int) $skill['completed'] ?>/<?= (int) $skill['total'] ?> · <?= e($skill['current']) ?>
              </p>
            </div>
          <?php endforeach; ?>
        </div>
        <a href="<?= e(base_url('skills.php')) ?>" class="btn btn-secondary btn-sm" style="margin-top:16px;">View Skills</a>
      <?php else: ?>
        <p class="text-muted">Set skill goals to track progression.</p>
        <a href="<?= e(base_url('goals.php')) ?>" class="btn btn-secondary btn-sm">Set Goals</a>
      <?php endif; ?>
    </article>
  </div>
</div>

<?php if (count($chartValues) > 0): ?>
<script>
(function () {
  var ctx = document.getElementById('dashboard-chart');
  if (!ctx || typeof Chart === 'undefined') return;

  // Build red gradient fill
  var gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 200);
  gradient.addColorStop(0, 'rgba(232,0,13,0.25)');
  gradient.addColorStop(1, 'rgba(232,0,13,0)');

  new Chart(ctx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [{
        label: <?= json_encode($chartMetric) ?>,
        data: <?= json_encode($chartValues) ?>,
        borderColor: '#e8000d',
        backgroundColor: gradient,
        fill: true,
        tension: 0.4,
        pointRadius: 4,
        pointBackgroundColor: '#e8000d',
        pointBorderColor: '#080808',
        pointBorderWidth: 2,
        pointHoverRadius: 6,
        pointHoverBackgroundColor: '#ffffff',
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#141414',
          borderColor: '#e8000d',
          borderWidth: 1,
          titleColor: '#f5f5f5',
          bodyColor: '#666666',
          titleFont: { family: "'Bebas Neue', sans-serif", size: 14 },
          bodyFont:  { family: "'DM Sans', sans-serif", size: 13 },
          padding: 12,
          cornerRadius: 8,
        }
      },
      scales: {
        x: {
          ticks: { color: '#666', font: { family: "'DM Sans', sans-serif", size: 11 } },
          grid:  { color: 'rgba(255,255,255,0.04)' },
          border: { color: '#1f1f1f' }
        },
        y: {
          ticks: { color: '#666', font: { family: "'DM Sans', sans-serif", size: 11 } },
          grid:  { color: 'rgba(255,255,255,0.04)' },
          border: { color: '#1f1f1f' }
        }
      },
      interaction: { mode: 'index', intersect: false },
    }
  });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
