// === GUARD CREATOR STUDIO ===
// Jalan paling awal (dipanggil dari <head> studio.html, sebelum render).
// Bukan login -> redirect login. Login tapi bukan creator -> redirect login.
function guardCreatorStudio() {
  if (!isLoggedIn()) {
    redirectToLogin('Silakan login dengan akun creator untuk membuka Creator Studio.');
    return false;
  }
  if (getRole() !== 'creator') {
    redirectToLogin('Creator Studio hanya untuk akun creator. Akun kamu ber-role user.');
    return false;
  }
  return true;
}

guardCreatorStudio();

window.addEventListener('pageshow', event => {
  if (event.persisted) guardCreatorStudio();
});
