// === REGISTER ===
// Alur: submit -> POST /api/auth/register (role dipaksa 'user' di backend)
// -> otomatis login -> redirect index.html.
const registerForm = document.querySelector('#register-form');
const registerMessage = document.querySelector('#register-message');

async function submitRegister(event) {
  event.preventDefault();

  const submitBtn = registerForm.querySelector('button[type="submit"]');
  const { name, email, password } = Object.fromEntries(new FormData(registerForm));

  setBusy(submitBtn, true, 'Mendaftar...');
  showMessage(registerMessage, '');
  clearFieldErrors(registerForm);

  try {
    await apiFetch('/auth/register', {
      method: 'POST',
      auth: false,
      body: JSON.stringify({ name: name.trim(), email: email.trim(), password }),
    });
    await login(email.trim(), password);
    window.location.href = 'index.html';
  } catch (error) {
    if (error.status === 422) {
      showFieldErrors(registerForm, error.body.errors);
    } else {
      showMessage(registerMessage, errorMessage(error), 'error');
    }
    setBusy(submitBtn, false);
  }
}

registerForm.addEventListener('submit', submitRegister);
