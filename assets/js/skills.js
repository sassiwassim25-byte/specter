/**
 * Spectre — Skill progression checkboxes
 */
(function () {
  'use strict';

  const csrf = document.getElementById('csrf-token')?.value;
  const apiUrl = document.getElementById('api-skill-update')?.value;

  document.querySelectorAll('.skill-stage input[type="checkbox"]').forEach(function (checkbox) {
    checkbox.addEventListener('change', async function () {
      const stage = checkbox.closest('.skill-stage');
      if (!stage || stage.classList.contains('skill-stage--locked')) {
        checkbox.checked = false;
        return;
      }

      const skillName = stage.dataset.skill;
      const stageIndex = parseInt(stage.dataset.stage, 10);
      const completed = checkbox.checked;

      checkbox.disabled = true;

      const result = await spectreFetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          csrf_token: csrf,
          skill_name: skillName,
          stage_index: stageIndex,
          completed: completed,
        }),
      });
      if (!result.ok) {
        checkbox.checked = !completed;
        checkbox.disabled = false;
        return;
      }
      showToast('Progress saved.', 'success');
      window.location.reload();
    });
  });
})();
