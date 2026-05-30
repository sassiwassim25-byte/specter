<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

require_once __DIR__ . '/includes/skills-data.php';

$page_title   = 'Skills';
$current_page = 'skills';
$extra_css    = ['assets/css/skills.css'];
$extra_js     = ['assets/js/skills.js'];

$definitions = get_skill_definitions();
$progressions = [];

try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $userId = (int) $_SESSION['user_id'];

    foreach (array_keys($definitions) as $skillName) {
        $stmt = $pdo->prepare(
            'SELECT current_stage, stages_json FROM skill_progressions
             WHERE user_id = :user_id AND skill_name = :skill_name LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'skill_name' => $skillName]);
        $row = $stmt->fetch();

        if (!$row) {
            $stages = $definitions[$skillName];
            $insert = $pdo->prepare(
                'INSERT INTO skill_progressions (user_id, skill_name, current_stage, stages_json)
                 VALUES (:user_id, :skill_name, 0, :stages_json)'
            );
            $insert->execute([
                'user_id'     => $userId,
                'skill_name'  => $skillName,
                'stages_json' => default_stages_json($stages),
            ]);
            $row = [
                'current_stage' => 0,
                'stages_json'   => default_stages_json($stages),
            ];
        }

        $progressions[$skillName] = parse_skill_progression($row);
        $progressions[$skillName]['stages'] = $definitions[$skillName];
    }
} catch (Throwable $e) {
    error_log('Skills page: ' . $e->getMessage());
    foreach (array_keys($definitions) as $skillName) {
        $progressions[$skillName] = [
            'stages'        => $definitions[$skillName],
            'completed'     => [],
            'current_stage' => 0,
        ];
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Skill Progression</h1>
    <p class="text-muted">Track your path through each calisthenics skill line.</p>
  </div>

  <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" id="api-skill-update" value="<?= e(base_url('api/skill-update.php')) ?>">

  <div class="skills-grid">
    <?php foreach ($definitions as $skillName => $stages): ?>
      <?php
        $prog = $progressions[$skillName] ?? ['completed' => [], 'current_stage' => 0];
        $completed = $prog['completed'];
        $total = count($stages);
        $doneCount = count($completed);
        $pct = $total > 0 ? round(($doneCount / $total) * 100) : 0;
        $currentIdx = $total;
        foreach ($stages as $i => $_) {
            if (!in_array($i, $completed, true)) {
                $currentIdx = $i;
                break;
            }
        }
        $allDone = $doneCount >= $total;
      ?>
      <article class="card skill-card" data-skill="<?= e($skillName) ?>">
        <h2><?= e($skillName) ?></h2>
        <div class="skill-progress-bar">
          <div class="skill-progress-bar__fill" style="width:<?= (int) $pct ?>%"></div>
        </div>
        <p class="text-muted" style="font-size:0.8125rem;margin-bottom:12px;">
          <?= $doneCount ?> of <?= $total ?> stages
        </p>
        <ol class="skill-stages">
          <?php foreach ($stages as $idx => $stageLabel): ?>
            <?php
              $isCompleted = in_array($idx, $completed, true);
              $isCurrent = !$allDone && $idx === $currentIdx;
              $isLocked = !$isCompleted && !$isCurrent;
              $class = 'skill-stage';
              if ($isCompleted) {
                  $class .= ' skill-stage--completed';
              } elseif ($isCurrent) {
                  $class .= ' skill-stage--current';
              } else {
                  $class .= ' skill-stage--locked';
              }
            ?>
            <li
              class="<?= e($class) ?>"
              data-skill="<?= e($skillName) ?>"
              data-stage="<?= (int) $idx ?>"
            >
              <input
                type="checkbox"
                id="skill-<?= e(preg_replace('/\s+/', '-', $skillName)) ?>-<?= (int) $idx ?>"
                <?= $isCompleted ? 'checked' : '' ?>
                <?= $isLocked ? 'disabled' : '' ?>
                aria-label="<?= e($stageLabel) ?>"
              >
              <span class="skill-stage__num"><?= (int) ($idx + 1) ?></span>
              <span class="skill-stage__label"><?= e($stageLabel) ?></span>
            </li>
          <?php endforeach; ?>
        </ol>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
