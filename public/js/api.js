// === API CLIENT ===
// Semua request ke backend lewat sini. Tugasnya:
// 1. Tambahin header Authorization: Bearer <token> kalau sudah login.
// 2. Set Content-Type: application/json kecuali body-nya FormData (upload file).
// 3. Kalau server balas 401 (token kedaluwarsa) -> hapus sesi + redirect ke login.
// 4. Kalau status bukan 2xx -> lempar Error yang bawa .status dan .body,
//    biar pemanggil bisa bedain 422 (validasi) / 403 (akses) / 404 (tidak ada).
const SESSION_KEYS = ['token', 'userRole', 'userName'];

const getToken = () => localStorage.getItem('token');
const getRole = () => localStorage.getItem('userRole');
const isLoggedIn = () => Boolean(getToken());
const isCreator = () => isLoggedIn() && getRole() === 'creator';

async function apiFetch(endpoint, options = {}) {
  const { auth = true, handle401 = auth, headers: extraHeaders, ...fetchOptions } = options;
  const token = getToken();

  const headers = { Accept: 'application/json', ...extraHeaders };

  if (fetchOptions.body && !(fetchOptions.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }

  if (auth && token) {
    headers.Authorization = `Bearer ${token}`;
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, { ...fetchOptions, headers });

  if (response.status === 401 && handle401) {
    handleExpiredSession();
    const error = new Error('Sesi berakhir, silakan login kembali.');
    error.status = 401;
    error.handled = true;
    throw error;
  }

  if (!response.ok) {
    const body = await response.json().catch(() => null);
    const error = new Error(body?.message || `Server membalas dengan status ${response.status}.`);
    error.status = response.status;
    error.body = body;
    throw error;
  }

  if (response.status === 204) return null;

  return response.json();
}

function errorMessage(error) {
  return error instanceof TypeError
    ? 'Tidak dapat terhubung ke server. Pastikan server Laravel (php artisan serve) berjalan.'
    : error.message;
}

function saveSession(result) {
  localStorage.setItem('token', result.token);
  localStorage.setItem('userRole', result.user.role);
  localStorage.setItem('userName', result.user.name);
}

function clearSession() {
  SESSION_KEYS.forEach(key => localStorage.removeItem(key));
}

function setFlash(text, type = 'error') {
  sessionStorage.setItem('flash', JSON.stringify({ text, type }));
}

function takeFlash() {
  const raw = sessionStorage.getItem('flash');
  sessionStorage.removeItem('flash');
  return raw ? JSON.parse(raw) : null;
}

function redirectToLogin(message, type = 'error') {
  if (message) setFlash(message, type);
  window.location.replace('login.html');
}

function handleExpiredSession() {
  clearSession();
  redirectToLogin('Sesi kamu telah berakhir atau token tidak valid. Silakan login kembali.');
}

async function login(email, password) {
  const result = await apiFetch('/auth/login', {
    method: 'POST',
    auth: false,
    body: JSON.stringify({ email, password }),
  });
  saveSession(result);
  return result.user;
}

async function logout() {
  try {
    await apiFetch('/auth/logout', { method: 'POST', handle401: false });
  } catch (error) {
    console.warn('Logout di server gagal:', errorMessage(error));
  } finally {
    clearSession();
    redirectToLogin('Kamu sudah logout.', 'success');
  }
}
