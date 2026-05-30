/**
 * Spectre — Exercise library client-side filter + modal
 */
(function () {
  'use strict';

  const data = window.SPECTRE_EXERCISES || [];
  const grid = document.getElementById('exercise-grid');
  const searchInput = document.getElementById('exercise-search');
  const categoryFilter = document.getElementById('filter-category');
  const difficultyFilter = document.getElementById('filter-difficulty');
  const muscleFilter = document.getElementById('filter-muscle');
  const resultCount = document.getElementById('exercise-count');
  const modalOverlay = document.getElementById('exercise-modal');
  const modalClose = document.getElementById('modal-close');

  if (!grid) return;

  function truncate(text, len) {
    if (!text || text.length <= len) return text || '';
    return text.slice(0, len).trim() + '…';
  }

  function badgeClass(type, value) {
    if (type === 'category') return 'badge badge-accent';
    if (value === 'beginner') return 'badge';
    if (value === 'intermediate') return 'badge badge-mesomorph';
    return 'badge badge-endomorph';
  }

  function renderCard(ex) {
    const card = document.createElement('article');
    card.className = 'card exercise-card';
    card.dataset.id = String(ex.id);
    card.innerHTML = `
      <div class="exercise-card__badges">
        <span class="${badgeClass('category', ex.category)}">${ex.category}</span>
        <span class="${badgeClass('difficulty', ex.difficulty)}">${ex.difficulty}</span>
      </div>
      <h3>${ex.name}</h3>
      <p class="exercise-card__muscles">${ex.target_muscles}</p>
      <p class="exercise-card__desc">${truncate(ex.description, 100)}</p>
    `;
    card.addEventListener('click', function () { openModal(ex); });
    return card;
  }

  function filterExercises() {
    const q = (searchInput?.value || '').toLowerCase().trim();
    const cat = categoryFilter?.value || '';
    const diff = difficultyFilter?.value || '';
    const muscle = muscleFilter?.value || '';

    return data.filter(function (ex) {
      if (cat && ex.category !== cat) return false;
      if (diff && ex.difficulty !== diff) return false;
      if (muscle && !ex.target_muscles.toLowerCase().includes(muscle.toLowerCase())) return false;
      if (q) {
        const hay = (ex.name + ' ' + ex.description + ' ' + ex.target_muscles).toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  }

  function render() {
    const filtered = filterExercises();
    grid.innerHTML = '';

    if (resultCount) {
      resultCount.textContent = filtered.length + ' exercise' + (filtered.length !== 1 ? 's' : '');
    }

    if (filtered.length === 0) {
      grid.innerHTML = '<p class="exercise-empty">No exercises match your filters.</p>';
      return;
    }

    filtered.forEach(function (ex) {
      grid.appendChild(renderCard(ex));
    });
  }

  function openModal(ex) {
    if (!modalOverlay) return;
    document.getElementById('modal-name').textContent = ex.name;
    document.getElementById('modal-category').textContent = ex.category;
    document.getElementById('modal-difficulty').textContent = ex.difficulty;
    document.getElementById('modal-muscles').textContent = ex.target_muscles;
    document.getElementById('modal-instructions').textContent = ex.instructions;
    modalOverlay.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    if (!modalOverlay) return;
    modalOverlay.classList.remove('is-open');
    document.body.style.overflow = '';
  }

  [searchInput, categoryFilter, difficultyFilter, muscleFilter].forEach(function (el) {
    el?.addEventListener('input', render);
    el?.addEventListener('change', render);
  });

  modalClose?.addEventListener('click', closeModal);
  modalOverlay?.addEventListener('click', function (e) {
    if (e.target === modalOverlay) closeModal();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeModal();
  });

  render();
})();
