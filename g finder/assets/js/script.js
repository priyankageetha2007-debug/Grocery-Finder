/**
 * Interactive Client-side Script
 * Grocery Finder Supermarket System
 */

document.addEventListener('DOMContentLoaded', () => {

  // Auto-dismiss Flash Alerts after 5 seconds
  const flashAlerts = document.querySelectorAll('.clay-alert');
  flashAlerts.forEach(alert => {
    setTimeout(() => {
      if (alert.isConnected && typeof bootstrap !== 'undefined' && bootstrap.Alert) {
        bootstrap.Alert.getOrCreateInstance(alert).close();
      }
    }, 5000);
  });

  // Attach Confirm Dialogs to forms with class '.confirm-action'
  const confirmForms = document.querySelectorAll('form.confirm-action');
  confirmForms.forEach(form => {
    form.addEventListener('submit', (e) => {
      const message = form.getAttribute('data-confirm') || 'Are you sure you want to perform this action?';
      if (!confirm(message)) {
        e.preventDefault();
      }
    });
  });

  // Live Debounced Product Search (600ms debounce)
  const searchInput = document.querySelector('.live-search-input');
  if (searchInput) {
    let debounceTimer;
    searchInput.addEventListener('input', (e) => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => {
        const form = searchInput.closest('form');
        if (form) {
          // Only auto-submit if input is not required OR has text entered
          if (!searchInput.hasAttribute('required') || searchInput.value.trim().length > 0) {
            form.submit();
          }
        }
      }, 600);
    });
  }

  // Quantity +/- incrementers & manual change handler
  const qtyDecrementers = document.querySelectorAll('.qty-btn-minus');
  const qtyIncrementers = document.querySelectorAll('.qty-btn-plus');
  const qtyInputs = document.querySelectorAll('.qty-input');

  function normalizeQuantity(input) {
    const min = parseInt(input.getAttribute('min') || '1', 10);
    const max = parseInt(input.getAttribute('max') || '999', 10);
    if (max < min) return false;

    const value = Number(input.value);
    input.value = Math.min(max, Math.max(min, Number.isFinite(value) ? Math.trunc(value) : min));
    if (value > max) alert(`Maximum available stock is ${max}.`);
    return true;
  }

  qtyDecrementers.forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('.qty-input');
      if (input && normalizeQuantity(input) && Number(input.value) > Number(input.min || 1)) {
        input.value = Number(input.value) - 1;
        const form = btn.closest('form.auto-submit-qty');
        if (form) form.requestSubmit();
      }
    });
  });

  qtyIncrementers.forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.parentElement.querySelector('.qty-input');
      if (input && normalizeQuantity(input)) {
        const max = parseInt(input.getAttribute('max') || '999', 10);
        if (Number(input.value) < max) {
          input.value = Number(input.value) + 1;
          const form = btn.closest('form.auto-submit-qty');
          if (form) form.requestSubmit();
        } else {
          alert(`Maximum available stock is ${max}.`);
        }
      }
    });
  });

  qtyInputs.forEach(input => {
    input.addEventListener('change', () => {
      if (!normalizeQuantity(input)) return;
      const form = input.closest('form.auto-submit-qty');
      if (form) {
        form.requestSubmit();
      }
    });
  });

});
