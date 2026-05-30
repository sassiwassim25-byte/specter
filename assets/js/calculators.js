/**
 * Spectre — Fitness calculators (client-side)
 */
(function () {
  'use strict';

  const prefilled = window.SPECTRE_CALC || {};
  let macroChart = null;

  const tabs = document.querySelectorAll('.calc-tab');
  const panels = document.querySelectorAll('.calc-panel');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      const target = tab.dataset.tab;
      tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
      panels.forEach(function (p) {
        p.classList.toggle('is-active', p.id === 'panel-' + target);
      });
    });
  });

  function bmiCategory(bmi) {
    if (bmi < 18.5) return { label: 'Underweight', cls: 'bmi-underweight' };
    if (bmi < 25) return { label: 'Normal', cls: 'bmi-normal' };
    if (bmi < 30) return { label: 'Overweight', cls: 'bmi-overweight' };
    return { label: 'Obese', cls: 'bmi-obese' };
  }

  document.getElementById('bmi-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const h = parseFloat(document.getElementById('bmi-height').value);
    const w = parseFloat(document.getElementById('bmi-weight').value);
    if (!h || !w) return;

    const bmi = w / Math.pow(h / 100, 2);
    const cat = bmiCategory(bmi);
    document.getElementById('bmi-value').textContent = bmi.toFixed(1);
    const badge = document.getElementById('bmi-category');
    badge.textContent = cat.label;
    badge.className = 'bmi-indicator ' + cat.cls;
  });

  const activityMultipliers = {
    sedentary: 1.2,
    light: 1.375,
    moderate: 1.55,
    active: 1.725,
    very_active: 1.9,
  };

  document.getElementById('calories-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const age = parseInt(document.getElementById('cal-age').value, 10);
    const gender = document.getElementById('cal-gender').value;
    const h = parseFloat(document.getElementById('cal-height').value);
    const w = parseFloat(document.getElementById('cal-weight').value);
    const activity = document.getElementById('cal-activity').value;
    const mult = activityMultipliers[activity] || 1.2;

    let bmr;
    if (gender === 'female') {
      bmr = 10 * w + 6.25 * h - 5 * age - 161;
    } else {
      bmr = 10 * w + 6.25 * h - 5 * age + 5;
    }

    const tdee = bmr * mult;
    document.getElementById('cal-bmr').textContent = Math.round(bmr) + ' kcal';
    document.getElementById('cal-tdee').textContent = Math.round(tdee) + ' kcal';
    document.getElementById('macros-tdee').value = Math.round(tdee);
  });

  document.getElementById('protein-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const w = parseFloat(document.getElementById('protein-weight').value);
    const goal = document.getElementById('protein-goal').value;
    const multipliers = { build: 2.0, maintain: 1.6, lose: 1.8 };
    const grams = Math.round(w * (multipliers[goal] || 1.6));
    const perMeal = Math.round(grams / 4);

    document.getElementById('protein-total').textContent = grams + 'g / day';
    document.getElementById('protein-meal').textContent = '~' + perMeal + 'g per meal (4 meals)';
  });

  document.getElementById('macros-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const tdee = parseFloat(document.getElementById('macros-tdee').value);
    const goal = document.getElementById('macros-goal').value;
    const w = parseFloat(document.getElementById('macros-weight').value) || prefilled.weight || 70;

    let calories = tdee;
    if (goal === 'lose') calories = tdee - 500;
    if (goal === 'build') calories = tdee + 300;

    const proteinG = Math.round(w * (goal === 'build' ? 2.0 : 1.6));
    const proteinCal = proteinG * 4;
    const fatG = Math.round((calories * 0.25) / 9);
    const fatCal = fatG * 9;
    const carbG = Math.round((calories - proteinCal - fatCal) / 4);

    document.getElementById('macro-protein').textContent = proteinG + 'g';
    document.getElementById('macro-carbs').textContent = Math.max(0, carbG) + 'g';
    document.getElementById('macro-fat').textContent = fatG + 'g';
    document.getElementById('macro-calories').textContent = Math.round(calories) + ' kcal';

    if (typeof Chart === 'undefined') return;
    const ctx = document.getElementById('macro-chart');
    if (!ctx) return;

    if (macroChart) macroChart.destroy();
    macroChart = new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Protein', 'Carbs', 'Fat'],
        datasets: [{
          data: [proteinCal, Math.max(0, carbG) * 4, fatCal],
          backgroundColor: ['#c8ff00', '#6eb5ff', '#ff8c5a'],
          borderColor: '#1a1a1a',
          borderWidth: 2,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { labels: { color: '#888' } },
        },
      },
    });
  });

  if (prefilled.height) {
    ['bmi-height', 'cal-height'].forEach(function (id) {
      const el = document.getElementById(id);
      if (el) el.value = prefilled.height;
    });
  }
  if (prefilled.weight) {
    ['bmi-weight', 'cal-weight', 'protein-weight', 'macros-weight'].forEach(function (id) {
      const el = document.getElementById(id);
      if (el) el.value = prefilled.weight;
    });
  }
  if (prefilled.age) {
    const el = document.getElementById('cal-age');
    if (el) el.value = prefilled.age;
  }
  if (prefilled.gender) {
    const el = document.getElementById('cal-gender');
    if (el) el.value = prefilled.gender;
  }
})();
