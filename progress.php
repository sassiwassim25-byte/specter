<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$page_title   = 'Progress';
$current_page = 'progress';
$extra_css    = ['assets/css/progress.css'];

$user = get_user();
$allProgress = [];
$personalRecords = [];
$weeklyVolume = [];
$weightHistory = [];
$availableMetrics = [];

$metricsByType = [
    'strength' => ['Pull-Ups', 'Dips', 'Push-Ups', 'Weighted Pull-Ups', 'Weighted Dips'],
    'skill'    => ['Handstand Hold (sec)', 'Front Lever Hold (sec)', 'Planche Hold (sec)'],
    'body'     => ['Weight (kg)', 'Height (cm)', 'Body Fat %'],
];

$defaultUnits = [
    'Pull-Ups' => 'reps',
    'Dips' => 'reps',
    'Push-Ups' => 'reps',
    'Weighted Pull-Ups' => 'reps',
    'Weighted Dips' => 'reps',
    'Handstand Hold (sec)' => 'sec',
    'Front Lever Hold (sec)' => 'sec',
    'Planche Hold (sec)' => 'sec',
    'Weight (kg)' => 'kg',
    'Height (cm)' => 'cm',
    'Body Fat %' => '%',
];

try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    $stmt = $pdo->prepare(
        'SELECT id, metric_type, metric_name, value, unit, recorded_date, notes
         FROM progress WHERE user_id = :user_id ORDER BY recorded_date ASC, id ASC'
    );
    $stmt->execute(['user_id' => $userId]);
    $allProgress = $stmt->fetchAll();

    $prStmt = $pdo->prepare(
        'SELECT metric_type, metric_name, MAX(value) AS best_value, unit,
                SUBSTRING_INDEX(GROUP_CONCAT(recorded_date ORDER BY value DESC, recorded_date DESC), ",", 1) AS pr_date
         FROM progress WHERE user_id = :user_id
         GROUP BY metric_type, metric_name, unit
         ORDER BY metric_type, metric_name'
    );
    $prStmt->execute(['user_id' => $userId]);
    $personalRecords = $prStmt->fetchAll();

    $volStmt = $pdo->prepare(
        "SELECT YEARWEEK(workout_date, 1) AS yw,
                MIN(workout_date) AS week_start,
                COUNT(*) AS sessions
         FROM workouts WHERE user_id = :user_id
           AND workout_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
         GROUP BY YEARWEEK(workout_date, 1)
         ORDER BY week_start ASC"
    );
    $volStmt->execute(['user_id' => $userId]);
    $weeklyVolume = $volStmt->fetchAll();

    foreach ($allProgress as $row) {
        $key = $row['metric_name'];
        if (!isset($availableMetrics[$key])) {
            $availableMetrics[$key] = [
                'type' => $row['metric_type'],
                'unit' => $row['unit'],
            ];
        }
    }
} catch (Throwable $e) {
    error_log('Progress page: ' . $e->getMessage());
}

$goalWeight = $user['weight_kg'] ? (float) $user['weight_kg'] : null;

$chartData = array_map(function ($row) {
    return [
        'id'             => (int) $row['id'],
        'metric_type'    => $row['metric_type'],
        'metric_name'    => $row['metric_name'],
        'value'          => (float) $row['value'],
        'unit'           => $row['unit'],
        'recorded_date'  => $row['recorded_date'],
        'notes'          => $row['notes'],
    ];
}, $allProgress);

$extra_js = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    'assets/js/progress-charts.js',
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Progress Tracking</h1>
    <p class="text-muted">Log metrics and visualize your training trajectory.</p>
  </div>

  <div class="progress-layout">
    <aside class="card">
      <h2>Log Entry</h2>
      <form id="progress-form" novalidate>
        <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" id="api-save" value="<?= e(base_url('api/progress-save.php')) ?>">

        <div class="form-group">
          <label for="metric_type">Metric Type</label>
          <select id="metric_type" name="metric_type" class="form-control" required>
            <option value="">Select type…</option>
            <option value="strength">Strength</option>
            <option value="skill">Skill</option>
            <option value="body">Body</option>
          </select>
        </div>

        <div class="form-group">
          <label for="metric_name">Metric</label>
          <select id="metric_name" name="metric_name" class="form-control" required disabled>
            <option value="">Select metric…</option>
          </select>
        </div>

        <div class="form-group">
          <label for="value">Value</label>
          <input type="number" id="value" name="value" class="form-control"
                 step="0.01" min="0.01" required>
        </div>

        <div class="form-group">
          <label for="unit">Unit</label>
          <input type="text" id="unit" name="unit" class="form-control" placeholder="reps, kg, sec…">
        </div>

        <div class="form-group">
          <label for="recorded_date">Date</label>
          <input type="date" id="recorded_date" name="recorded_date" class="form-control"
                 value="<?= e(date('Y-m-d')) ?>" required>
        </div>

        <div class="form-group">
          <label for="notes">Notes (optional)</label>
          <textarea id="notes" name="notes" class="form-control" rows="2"></textarea>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Save Entry</button>
      </form>
    </aside>

    <div>
      <article class="card chart-card">
        <div class="chart-toolbar">
          <h2 style="margin:0;flex:1;">Metric Trend</h2>
          <select id="chart-metric" class="form-control">
            <option value="">All logged metrics…</option>
            <?php foreach ($availableMetrics as $name => $meta): ?>
              <option value="<?= e($name) ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
          <select id="chart-range" class="form-control">
            <option value="7">Last 7 days</option>
            <option value="30" selected>Last 30 days</option>
            <option value="90">Last 90 days</option>
          </select>
        </div>
        <div class="chart-container">
          <canvas id="line-chart"></canvas>
        </div>
      </article>

      <div class="grid grid-2">
        <article class="card chart-card">
          <h2>Weekly Sessions</h2>
          <div class="chart-container">
            <canvas id="bar-chart"></canvas>
          </div>
        </article>

        <article class="card chart-card">
          <h2>Body Weight Trend</h2>
          <div class="chart-container">
            <canvas id="weight-chart"></canvas>
          </div>
        </article>
      </div>

      <article class="card" style="margin-top:24px;">
        <h2>Personal Records</h2>
        <?php if (count($personalRecords) > 0): ?>
          <table class="pr-table">
            <thead>
              <tr>
                <th>Metric</th>
                <th>Type</th>
                <th>Best</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($personalRecords as $pr): ?>
                <tr>
                  <td><?= e($pr['metric_name']) ?></td>
                  <td><span class="badge"><?= e(ucfirst($pr['metric_type'])) ?></span></td>
                  <td class="pr-value"><?= e((string) $pr['best_value']) ?> <?= e($pr['unit']) ?></td>
                  <td><?= e($pr['pr_date']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php else: ?>
          <p class="text-muted">Log entries to establish personal records.</p>
        <?php endif; ?>
      </article>
    </div>
  </div>
</div>

<script>
window.SPECTRE_PROGRESS = {
  entries: <?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  metricsByType: <?= json_encode($metricsByType, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  defaultUnits: <?= json_encode($defaultUnits, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  weeklyVolume: <?= json_encode(array_map(function ($r) {
      return ['week' => $r['week_start'], 'sessions' => (int) $r['sessions']];
  }, $weeklyVolume), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
  goalWeight: <?= json_encode($goalWeight) ?>
};
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
