/**
 * Spectre — Store listing filter
 */
(function () {
  'use strict';

  const tabs = document.querySelectorAll('.store-tab');
  const cards = document.querySelectorAll('.product-card');

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      const cat = tab.dataset.category || '';
      tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
      cards.forEach(function (card) {
        const match = !cat || card.dataset.category === cat;
        card.style.display = match ? '' : 'none';
      });
    });
  });
})();
