<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$page_title   = 'Calculators';
$current_page = 'calculators';
$extra_css    = ['assets/css/calculators.css'];
$extra_js     = [
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
    'assets/js/calculators.js',
];

$prefill = ['height' => null, 'weight' => null, 'age' => null, 'gender' => null];
if (is_logged_in()) {
    $user = get_user();
    if ($user) {
        $prefill['height'] = $user['height_cm'] ? (float) $user['height_cm'] : null;
        $prefill['weight'] = $user['weight_kg'] ? (float) $user['weight_kg'] : null;
        $prefill['age']    = $user['age'] ? (int) $user['age'] : null;
        $prefill['gender'] = $user['gender'] ?? null;
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
  <div class="section__title" style="text-align:left;">
    <h1>Fitness Calculators</h1>
    <p class="text-muted">BMI, calories, protein, and macro breakdown — instant results.</p>
  </div>

  <div class="calc-tabs" role="tablist">
    <button type="button" class="calc-tab is-active" data-tab="bmi" role="tab">BMI</button>
    <button type="button" class="calc-tab" data-tab="calories" role="tab">Calories</button>
    <button type="button" class="calc-tab" data-tab="protein" role="tab">Protein</button>
    <button type="button" class="calc-tab" data-tab="macros" role="tab">Macros</button>
  </div>

  <div id="panel-bmi" class="calc-panel is-active card">
    <div class="calc-layout">
      <form id="bmi-form">
        <div class="form-group">
          <label for="bmi-height">Height (cm)</label>
          <input type="number" id="bmi-height" class="form-control" min="100" max="250" step="0.1" required>
        </div>
        <div class="form-group">
          <label for="bmi-weight">Weight (kg)</label>
          <input type="number" id="bmi-weight" class="form-control" min="30" max="300" step="0.1" required>
        </div>
        <button type="submit" class="btn btn-primary">Calculate BMI</button>
      </form>
      <div class="calc-result">
        <p class="calc-result__value text-accent" id="bmi-value">—</p>
        <p class="calc-result__label">Body Mass Index</p>
        <span class="bmi-indicator" id="bmi-category">Enter values</span>
      </div>
    </div>
  </div>

  <div id="panel-calories" class="calc-panel card">
    <div class="calc-layout">
      <form id="calories-form">
        <div class="grid grid-2">
          <div class="form-group">
            <label for="cal-age">Age</label>
            <input type="number" id="cal-age" class="form-control" min="13" max="100" required>
          </div>
          <div class="form-group">
            <label for="cal-gender">Gender</label>
            <select id="cal-gender" class="form-control" required>
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select>
          </div>
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label for="cal-height">Height (cm)</label>
            <input type="number" id="cal-height" class="form-control" min="100" max="250" step="0.1" required>
          </div>
          <div class="form-group">
            <label for="cal-weight">Weight (kg)</label>
            <input type="number" id="cal-weight" class="form-control" min="30" max="300" step="0.1" required>
          </div>
        </div>
        <div class="form-group">
          <label for="cal-activity">Activity Level</label>
          <select id="cal-activity" class="form-control">
            <option value="sedentary">Sedentary (little exercise)</option>
            <option value="light">Light (1–3 days/week)</option>
            <option value="moderate" selected>Moderate (3–5 days/week)</option>
            <option value="active">Active (6–7 days/week)</option>
            <option value="very_active">Very Active (2× daily)</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Calculate</button>
      </form>
      <div class="calc-result">
        <p class="calc-result__value" id="cal-bmr">—</p>
        <p class="calc-result__label">BMR (Basal Metabolic Rate)</p>
        <p class="calc-result__value text-accent" id="cal-tdee" style="margin-top:16px;">—</p>
        <p class="calc-result__label">TDEE (Total Daily Energy)</p>
      </div>
    </div>
  </div>

  <div id="panel-protein" class="calc-panel card">
    <div class="calc-layout">
      <form id="protein-form">
        <div class="form-group">
          <label for="protein-weight">Weight (kg)</label>
          <input type="number" id="protein-weight" class="form-control" min="30" max="300" step="0.1" required>
        </div>
        <div class="form-group">
          <label for="protein-goal">Goal</label>
          <select id="protein-goal" class="form-control">
            <option value="build">Build Muscle</option>
            <option value="maintain" selected>Maintain</option>
            <option value="lose">Lose Fat</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Calculate Protein</button>
      </form>
      <div class="calc-result">
        <p class="calc-result__value text-accent" id="protein-total">—</p>
        <p class="calc-result__label">Daily Protein Target</p>
        <p class="calc-result__label" id="protein-meal" style="margin-top:12px;">—</p>
      </div>
    </div>
  </div>

  <div id="panel-macros" class="calc-panel card">
    <div class="calc-layout">
      <form id="macros-form">
        <div class="form-group">
          <label for="macros-tdee">TDEE (kcal)</label>
          <input type="number" id="macros-tdee" class="form-control" min="1000" max="6000" placeholder="Run Calories tab first">
        </div>
        <div class="form-group">
          <label for="macros-weight">Weight (kg)</label>
          <input type="number" id="macros-weight" class="form-control" min="30" max="300" step="0.1">
        </div>
        <div class="form-group">
          <label for="macros-goal">Goal</label>
          <select id="macros-goal" class="form-control">
            <option value="maintain">Maintain</option>
            <option value="lose">Lose Fat</option>
            <option value="build">Build Muscle</option>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">Calculate Macros</button>
      </form>
      <div>
        <div class="calc-result">
          <p class="calc-result__label">Daily Calories</p>
          <p class="calc-result__value text-accent" id="macro-calories">—</p>
          <div class="macro-breakdown">
            <div class="macro-row"><span>Protein</span><span id="macro-protein">—</span></div>
            <div class="macro-row"><span>Carbs</span><span id="macro-carbs">—</span></div>
            <div class="macro-row"><span>Fat</span><span id="macro-fat">—</span></div>
          </div>
        </div>
        <div class="macro-chart-wrap">
          <canvas id="macro-chart"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
window.SPECTRE_CALC = <?= json_encode($prefill, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
