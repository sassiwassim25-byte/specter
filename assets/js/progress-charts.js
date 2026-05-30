/**
 * Spectre — Progress charts and log form (Red theme)
 */
(function () {
  'use strict';

  const config      = window.SPECTRE_PROGRESS || {};
  const entries     = config.entries       || [];
  const metricsByType = config.metricsByType || {};
  const defaultUnits  = config.defaultUnits  || {};
  const weeklyVolume  = config.weeklyVolume  || [];
  const goalWeight    = config.goalWeight;

  const form        = document.getElementById('progress-form');
  const metricType  = document.getElementById('metric_type');
  const metricName  = document.getElementById('metric_name');
  const unitInput   = document.getElementById('unit');
  const chartMetric = document.getElementById('chart-metric');
  const chartRange  = document.getElementById('chart-range');
  const csrf        = document.getElementById('csrf-token')?.value;
  const apiSave     = document.getElementById('api-save')?.value;

  let lineChart   = null;
  let barChart    = null;
  let weightChart = null;

  /* ── Shared theme helpers ─────────────────────────────── */
  const THEME = {
    accent:      '#e8000d',
    accentGlow:  'rgba(232,0,13,0.18)',
    accentFade:  'rgba(232,0,13,0)',
    gridLine:    'rgba(255,255,255,0.04)',
    tickColor:   '#666666',
    bgTooltip:   '#141414',
    fontDisplay: "'Bebas Neue', sans-serif",
    fontBody:    "'DM Sans', sans-serif",
  };

  function redGradient(ctx, height) {
    const g = ctx.getContext('2d').createLinearGradient(0, 0, 0, height || 260);
    g.addColorStop(0, THEME.accentGlow);
    g.addColorStop(1, THEME.accentFade);
    return g;
  }

  function baseScales() {
    return {
      x: {
        ticks:  { color: THEME.tickColor, font: { family: THEME.fontBody, size: 11 } },
        grid:   { color: THEME.gridLine },
        border: { color: '#1f1f1f' },
      },
      y: {
        ticks:  { color: THEME.tickColor, font: { family: THEME.fontBody, size: 11 } },
        grid:   { color: THEME.gridLine },
        border: { color: '#1f1f1f' },
      },
    };
  }

  function tooltipConfig() {
    return {
      backgroundColor: THEME.bgTooltip,
      borderColor:     THEME.accent,
      borderWidth:     1,
      titleColor:      '#f5f5f5',
      bodyColor:       '#666666',
      titleFont:       { family: THEME.fontDisplay, size: 14 },
      bodyFont:        { family: THEME.fontBody,    size: 13 },
      padding:         12,
      cornerRadius:    8,
    };
  }

  /* ── Form helpers ─────────────────────────────────────── */
  function populateMetrics(type) {
    if (!metricName) return;
    metricName.innerHTML = '<option value="">Select metric…</option>';
    metricName.disabled = !type;
    if (!type || !metricsByType[type]) return;
    metricsByType[type].forEach(function (name) {
      const opt = document.createElement('option');
      opt.value = name;
      opt.textContent = name;
      metricName.appendChild(opt);
    });
  }

  metricType?.addEventListener('change', function () {
    populateMetrics(metricType.value);
    if (unitInput) unitInput.value = '';
  });

  metricName?.addEventListener('change', function () {
    const unit = defaultUnits[metricName.value];
    if (unit && unitInput) unitInput.value = unit;
  });

  /* ── Data helpers ─────────────────────────────────────── */
  function filterByRange(data, days) {
    const cutoff = new Date();
    cutoff.setDate(cutoff.getDate() - days);
    return data.filter(function (row) {
      return new Date(row.recorded_date) >= cutoff;
    });
  }

  function getMetricData(name, days) {
    let data = entries.filter(function (e) {
      return !name || e.metric_name === name;
    });
    if (days) data = filterByRange(data, days);
    return data;
  }

  /* ── Line chart ───────────────────────────────────────── */
  function buildLineChart() {
    const ctx = document.getElementById('line-chart');
    if (!ctx || typeof Chart === 'undefined') return;

    const name = chartMetric?.value || '';
    const days = parseInt(chartRange?.value || '30', 10);
    const data = getMetricData(name, days);

    const labels = data.map(function (d) { return d.recorded_date; });
    const values = data.map(function (d) { return d.value; });

    if (lineChart) lineChart.destroy();

    lineChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
          label:                name || 'All metrics',
          data:                 values,
          borderColor:          THEME.accent,
          backgroundColor:      redGradient(ctx, 260),
          fill:                 true,
          tension:              0.4,
          pointRadius:          4,
          pointBackgroundColor: THEME.accent,
          pointBorderColor:     '#080808',
          pointBorderWidth:     2,
          pointHoverRadius:     6,
          pointHoverBackgroundColor: '#ffffff',
          borderWidth:          2,
        }],
      },
      options: {
        responsive:          true,
        maintainAspectRatio: false,
        animation:           { duration: 800, easing: 'easeOutQuart' },
        plugins: {
          legend:  { display: false },
          tooltip: tooltipConfig(),
        },
        scales: baseScales(),
        interaction: { mode: 'index', intersect: false },
      },
    });
  }

  /* ── Bar chart (weekly sessions) ──────────────────────── */
  function buildBarChart() {
    const ctx = document.getElementById('bar-chart');
    if (!ctx || typeof Chart === 'undefined') return;

    const labels = weeklyVolume.map(function (w) { return w.week; });
    const values = weeklyVolume.map(function (w) { return w.sessions; });

    if (barChart) barChart.destroy();

    barChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label:           'Sessions',
          data:            values,
          backgroundColor: THEME.accentGlow,
          borderColor:     THEME.accent,
          borderWidth:     1,
          borderRadius:    4,
          borderSkipped:   false,
        }],
      },
      options: {
        responsive:          true,
        maintainAspectRatio: false,
        animation:           { duration: 700, easing: 'easeOutQuart' },
        plugins: {
          legend:  { display: false },
          tooltip: tooltipConfig(),
        },
        scales: {
          ...baseScales(),
          y: {
            ...baseScales().y,
            ticks: {
              ...baseScales().y.ticks,
              stepSize: 1,
              precision: 0,
            },
          },
        },
      },
    });
  }

  /* ── Weight chart ─────────────────────────────────────── */
  function buildWeightChart() {
    const ctx = document.getElementById('weight-chart');
    if (!ctx || typeof Chart === 'undefined') return;

    const weightData = entries.filter(function (e) {
      return e.metric_name === 'Weight (kg)';
    });
    const labels = weightData.map(function (d) { return d.recorded_date; });
    const values = weightData.map(function (d) { return d.value; });

    const datasets = [{
      label:                'Weight (kg)',
      data:                 values,
      borderColor:          THEME.accent,
      backgroundColor:      redGradient(ctx, 200),
      fill:                 true,
      tension:              0.4,
      pointRadius:          3,
      pointBackgroundColor: THEME.accent,
      pointBorderColor:     '#080808',
      pointBorderWidth:     2,
      borderWidth:          2,
    }];

    if (goalWeight && labels.length > 0) {
      datasets.push({
        label:       'Goal weight',
        data:        labels.map(function () { return goalWeight; }),
        borderColor: '#3b82f6',
        borderDash:  [6, 4],
        pointRadius: 0,
        fill:        false,
        borderWidth: 1.5,
      });
    }

    if (weightChart) weightChart.destroy();

    weightChart = new Chart(ctx, {
      type: 'line',
      data: { labels: labels, datasets: datasets },
      options: {
        responsive:          true,
        maintainAspectRatio: false,
        animation:           { duration: 700, easing: 'easeOutQuart' },
        plugins: {
          legend:  {
            display: goalWeight ? true : false,
            labels:  { color: THEME.tickColor, font: { family: THEME.fontBody, size: 11 } },
          },
          tooltip: tooltipConfig(),
        },
        scales: baseScales(),
        interaction: { mode: 'index', intersect: false },
      },
    });
  }

  /* ── Event wiring ─────────────────────────────────────── */
  chartMetric?.addEventListener('change', buildLineChart);
  chartRange?.addEventListener('change', buildLineChart);

  form?.addEventListener('submit', async function (e) {
    e.preventDefault();
    const submitBtn = form.querySelector('[type="submit"]');
    if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving…'; }

    const payload = {
      csrf_token:    csrf,
      metric_type:   metricType.value,
      metric_name:   metricName.value,
      value:         parseFloat(document.getElementById('value').value),
      unit:          unitInput.value,
      recorded_date: document.getElementById('recorded_date').value,
      notes:         document.getElementById('notes').value,
    };

    try {
      const result = await spectreFetch(apiSave, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload),
      });
      if (result.ok) {
        showToast('Progress logged.', 'success');
        setTimeout(function () { window.location.reload(); }, 600);
      } else {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Entry'; }
      }
    } catch (err) {
      showToast('Network error.', 'error');
      if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Entry'; }
    }
  });

  /* ── Init ─────────────────────────────────────────────── */
  if (typeof Chart !== 'undefined') {
    buildLineChart();
    buildBarChart();
    buildWeightChart();
  }
})();
