/**
 * Spectre — Cart page interactions
 */
(function () {
  'use strict';

  const csrf = document.getElementById('csrf-token')?.value;
  const apiUrl = document.getElementById('api-cart')?.value;

  async function cartAction(payload) {
    return spectreFetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ csrf_token: csrf }, payload)),
    });
  }

  document.querySelectorAll('.btn-remove-item').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      const result = await cartAction({
        action: 'remove',
        cart_id: btn.dataset.cartId ? parseInt(btn.dataset.cartId, 10) : null,
        product_id: parseInt(btn.dataset.productId, 10),
        size: btn.dataset.size,
      });
      if (result.ok) {
        showToast('Item removed.', 'success');
        window.location.reload();
      }
    });
  });

  document.querySelectorAll('.cart-qty').forEach(function (input) {
    input.addEventListener('change', async function () {
      const qty = parseInt(input.value, 10);
      if (qty < 1) {
        input.value = 1;
        return;
      }
      const result = await cartAction({
        action: 'update',
        cart_id: input.dataset.cartId ? parseInt(input.dataset.cartId, 10) : null,
        product_id: parseInt(input.dataset.productId, 10),
        size: input.dataset.size,
        quantity: qty,
      });
      if (result.ok) {
        showToast('Cart updated.', 'success');
        window.location.reload();
      }
    });
  });
})();
