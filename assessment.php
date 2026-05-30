<?php
declare(strict_types=1);

$page_title   = 'Body Type Assessment';
$current_page = 'assessment';
$extra_css    = ['assets/css/assessment.css'];
$extra_js     = ['assets/js/assessment.js'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="progress-ceiling">
  <div class="progress-ceiling__fill" id="progress-fill"></div>
</div>

<div class="container assessment-page animate-fade-up">
  <div class="assessment-header">
    <h1>Body Type Quiz</h1>
    <div class="assessment-pills" id="assessment-pills"></div>
    <p class="text-muted" id="progress-step">Question 1 of 10</p>
  </div>

  <form id="quiz-form" class="quiz-form" novalidate>
    <input type="hidden" id="csrf-token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" id="api-save-url" value="<?= e(base_url('api/assessment-save.php')) ?>">
    
    <div class="quiz-viewport" id="quiz-viewport"></div>
    
    <div class="quiz-nav">
      <button type="button" class="btn btn-secondary" id="btn-prev">Back</button>
      <button type="button" class="btn btn-primary" id="btn-next">Next</button>
    </div>
  </form>

  <div class="card result-card" id="result-card">
    <div class="result-badge-wrap">
      <span class="badge" id="result-badge"></span>
    </div>
    <h2 class="result-card__type" id="result-type"></h2>
    <p id="result-description" class="text-muted"></p>
    <ul class="result-card__traits" id="result-traits"></ul>
    <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary pulse-btn">Create Your Account</a>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
