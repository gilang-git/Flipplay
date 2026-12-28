// === FORM HELPERS ===
// showFieldErrors: tampilkan pesan 422 dari Laravel per input + aria-invalid.
// setBusy: disable tombol + ganti teks saat request berjalan (anti double-submit).
// showMessage: set teks + kelas (success/error) ke elemen pesan.
function showFieldErrors(form, errors = {}) {
  Object.entries(errors).forEach(([field, messages]) => {
    const errorEl = form.querySelector(`#error-${field}`);
    const input = form.elements[field];
    if (errorEl) errorEl.textContent = messages[0];
    if (input) input.setAttribute('aria-invalid', 'true');
  });
  form.querySelector('[aria-invalid="true"]')?.focus();
}

function clearFieldErrors(form) {
  form.querySelectorAll('.field-error').forEach(el => (el.textContent = ''));
  form.querySelectorAll('[aria-invalid]').forEach(el => el.removeAttribute('aria-invalid'));
}

function setBusy(button, busy, busyText) {
  if (busy) {
    button.dataset.idleText = button.textContent;
    button.textContent = busyText;
  } else if (button.dataset.idleText) {
    button.textContent = button.dataset.idleText;
  }
  button.disabled = busy;
  button.setAttribute('aria-busy', String(busy));
}

function showMessage(el, text, type = '') {
  el.textContent = text;
  el.className = `message ${type}`.trim();
}
