// === LOGIN ===
// Alur: submit -> POST /api/auth/login -> token+role disimpan di localStorage
// -> redirect index.html. Kalau sudah login, tampilkan catatan sesi aktif.
const loginForm = document.querySelector('#login-form');
const loginMessage = document.querySelector('#login-message');

function renderFlash() {
  const flash = takeFlash();
  const flashEl = document.querySelector('#flash-message');
  if (!flash) return;

  flashEl.textContent = flash.text;
  flashEl.className = `banner ${flash.type}`;
}

function renderCurrentSession() {
  if (!isLoggedIn()) return;

  const note = document.querySelector('#current-session');
  note.textContent = `Kamu sedang login sebagai ${localStorage.getItem('userName')} (${getRole()}). Login dengan akun lain untuk berganti akun.`;
  note.classList.remove('hidden');
}

async function submitLogin(event) {
  event.preventDefault();

  const submitBtn = loginForm.querySelector('button[type="submit"]');
  setBusy(submitBtn, true, 'Memproses...');
  showMessage(loginMessage, '');
  clearFieldErrors(loginForm);

  try {
    await login(loginForm.email.value.trim(), loginForm.password.value);
    window.location.href = 'index.html';
  } catch (error) {
    if (error.status === 422) {
      showFieldErrors(loginForm, error.body.errors);
    } else {
      showMessage(loginMessage, errorMessage(error), 'error');
    }
    setBusy(submitBtn, false);
  }
}

renderFlash();
renderCurrentSession();
loginForm.addEventListener('submit', submitLogin);
