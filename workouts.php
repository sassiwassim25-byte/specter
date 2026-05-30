<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$page_title   = 'Workouts';
$current_page = 'workouts';
$extra_css    = ['assets/css/workouts.css'];
$extra_js     = ['assets/js/workouts.js'];

require_once __DIR__ . '/includes/header.php';
$user = get_user();
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Workout Generator</h1>
    <p class="text-muted">
      Plans adapt to your
      <?php if (!empty($user['body_type'])): ?>
        <span class="badge badge-<?= e($user['body_type']) ?>"><?= e(ucfirst($user['body_type'])) ?></span>
      <?php else: ?>
        body type
      <?php endif; ?>
      and training level.
    </p>
  </div>

  <div class="workout-layout">
    <aside class="card">
      <h2>Plan Settings</h2>
      <form id="workout-form" novalidate>
        <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" id="api-generate" value="<?= e(base_url('api/workout-generator.php')) ?>">
        <input type="hidden" id="api-save" value="<?= e(base_url('api/workout-save.php')) ?>">

        <div class="form-group">
          <label for="frequency">Training Frequency</label>
          <select id="frequency" name="frequency" class="form-control" required>
            <option value="3">3 days / week</option>
            <option value="4" selected>4 days / week</option>
            <option value="5">5 days / week</option>
          </select>
        </div>

        <div class="form-group">
          <label for="duration">Session Duration</label>
          <select id="duration" name="duration" class="form-control" required>
            <option value="30">30 minutes</option>
            <option value="45" selected>45 minutes</option>
            <option value="60">60 minutes</option>
          </select>
        </div>

        <div class="form-group">
          <label for="focus">Training Focus</label>
          <select id="focus" name="focus" class="form-control" required>
            <option value="strength">Strength</option>
            <option value="skill">Skill</option>
            <option value="conditioning">Conditioning</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;">Generate Plan</button>
      </form>
    </aside>

    <section>
      <div id="plan-output" class="plan-output">
        <div class="plan-actions">
          <button type="button" class="btn btn-primary" id="btn-save-plan" disabled>Save Plan</button>
          <button type="button" class="btn btn-secondary" id="btn-regenerate" disabled>Regenerate</button>
        </div>
        <div class="accordion" id="plan-accordion" style="margin-top:16px;"></div>
      </div>

      <div class="card plan-empty" id="plan-placeholder">
        <p>Configure your settings and hit <strong>Generate Plan</strong> to build your weekly program.</p>
      </div>
    </section>
  </div>
</div>

<script>
(function () {
  var output = document.getElementById('plan-output');
  var placeholder = document.getElementById('plan-placeholder');
  var observer = new MutationObserver(function () {
    if (output && output.classList.contains('is-visible') && placeholder) {
      placeholder.style.display = 'none';
    }
  });
  if (output) observer.observe(output, { attributes: true, attributeFilter: ['class'] });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
