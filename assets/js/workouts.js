/**
 * Spectre — Workout generator UI
 */
(function () {
  'use strict';

  const form = document.getElementById('workout-form');
  const output = document.getElementById('plan-output');
  const accordion = document.getElementById('plan-accordion');
  const btnSave = document.getElementById('btn-save-plan');
  const btnRegen = document.getElementById('btn-regenerate');
  const csrf = document.getElementById('csrf-token')?.value;
  const apiGenerate = document.getElementById('api-generate')?.value;
  const apiSave = document.getElementById('api-save')?.value;

  let currentPlan = null;

  function renderPlan(plan) {
    if (!accordion || !output) return;
    currentPlan = plan;
    accordion.innerHTML = '';

    plan.days.forEach(function (day) {
      const item = document.createElement('div');
      item.className = 'accordion-item';
      if (day.day === 1) item.classList.add('is-open');

      let exercisesHtml = '';
      day.exercises.forEach(function (ex) {
        exercisesHtml += `
          <div class="exercise-row">
            <div>
              <strong>${ex.name}</strong>
              <div class="exercise-row__meta">${ex.category}</div>
            </div>
            <div class="exercise-row__meta">${ex.sets} sets · ${ex.reps} reps · ${ex.rest} rest</div>
          </div>`;
      });

      item.innerHTML = `
        <button type="button" class="accordion-header" aria-expanded="${day.day === 1}">
          <span>Day ${day.day}: ${day.title}</span>
          <span class="accordion-header__icon">▼</span>
        </button>
        <div class="accordion-body">${exercisesHtml}</div>
      `;

      const header = item.querySelector('.accordion-header');
      header.addEventListener('click', function () {
        const open = item.classList.toggle('is-open');
        header.setAttribute('aria-expanded', open ? 'true' : 'false');
      });

      accordion.appendChild(item);
    });

    output.classList.add('is-visible');
    if (btnSave) btnSave.disabled = false;
    if (btnRegen) btnRegen.disabled = false;
  }

  async function generatePlan() {
    const frequency = parseInt(form.frequency.value, 10);
    const duration = parseInt(form.duration.value, 10);
    const focus = form.focus.value;

    if (btnSave) btnSave.disabled = true;

    try {
      const result = await spectreFetch(apiGenerate, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: csrf, frequency, duration, focus }),
      });
      if (!result.ok) return;
      renderPlan(result.json.data.plan);
      showToast('Workout plan generated.', 'success');
    } catch (err) {
      showToast('Network error. Try again.', 'error');
    }
  }

  form?.addEventListener('submit', function (e) {
    e.preventDefault();
    generatePlan();
  });

  btnRegen?.addEventListener('click', function () {
    generatePlan();
  });

  btnSave?.addEventListener('click', async function () {
    if (!currentPlan) return;
    btnSave.disabled = true;
    try {
      const result = await spectreFetch(apiSave, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf_token: csrf, plan: currentPlan }),
      });
      if (result.ok) {
        showToast('Plan saved to your library.', 'success');
      } else {
        btnSave.disabled = false;
      }
    } catch (err) {
      showToast('Network error saving plan.', 'error');
      btnSave.disabled = false;
    }
  });
})();
