<?php
declare(strict_types=1);

$page_title   = 'Exercise Library';
$current_page = 'exercises';
$extra_css    = ['assets/css/exercises.css'];
$extra_js     = ['assets/js/exercises.js'];

$exercises = [];
$muscles = [];

try {
    require_once __DIR__ . '/includes/db.php';
    $pdo = get_db();
    $stmt = $pdo->query(
        'SELECT id, name, category, difficulty, target_muscles, description, instructions
         FROM exercises ORDER BY category, name'
    );
    $exercises = $stmt->fetchAll();

    foreach ($exercises as $ex) {
        foreach (explode(',', $ex['target_muscles']) as $part) {
            $part = trim($part);
            if ($part !== '') {
                $muscles[$part] = true;
            }
        }
    }
    ksort($muscles);
} catch (Throwable $e) {
    error_log('Exercises page: ' . $e->getMessage());
}

$exerciseJson = array_map(function ($ex) {
    return [
        'id'             => (int) $ex['id'],
        'name'           => $ex['name'],
        'category'       => $ex['category'],
        'difficulty'     => $ex['difficulty'],
        'target_muscles' => $ex['target_muscles'],
        'description'    => $ex['description'],
        'instructions'   => $ex['instructions'],
    ];
}, $exercises);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Exercise Library</h1>
    <p class="text-muted"><span id="exercise-count"><?= count($exercises) ?> exercises</span> — search and filter instantly.</p>
  </div>

  <div class="exercise-toolbar">
    <input type="search" id="exercise-search" class="form-control" placeholder="Search exercises…" aria-label="Search exercises">
    <select id="filter-category" class="form-control" aria-label="Filter by category">
      <option value="">All categories</option>
      <option value="push">Push</option>
      <option value="pull">Pull</option>
      <option value="legs">Legs</option>
      <option value="core">Core</option>
      <option value="skill">Skill</option>
    </select>
    <select id="filter-difficulty" class="form-control" aria-label="Filter by difficulty">
      <option value="">All difficulties</option>
      <option value="beginner">Beginner</option>
      <option value="intermediate">Intermediate</option>
      <option value="advanced">Advanced</option>
    </select>
    <select id="filter-muscle" class="form-control" aria-label="Filter by muscle group">
      <option value="">All muscle groups</option>
      <?php foreach (array_keys($muscles) as $muscle): ?>
        <option value="<?= e($muscle) ?>"><?= e($muscle) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div class="exercise-grid" id="exercise-grid"></div>
</div>

<div class="modal-overlay" id="exercise-modal" role="dialog" aria-modal="true" aria-labelledby="modal-name">
  <div class="modal">
    <button type="button" class="modal__close" id="modal-close" aria-label="Close">&times;</button>
    <h2 class="modal__title" id="modal-name"></h2>
    <div class="modal__meta">
      <span class="badge badge-accent" id="modal-category"></span>
      <span class="badge" id="modal-difficulty"></span>
    </div>
    <div class="modal__section">
      <h3>Target Muscles</h3>
      <p id="modal-muscles"></p>
    </div>
    <div class="modal__section">
      <h3>Instructions</h3>
      <p id="modal-instructions"></p>
    </div>
  </div>
</div>

<script>
window.SPECTRE_EXERCISES = <?= json_encode($exerciseJson, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
