// === NAVIGASI ===
// Tugas: tampilkan/sembunyikan link sesuai status login (desktop + mobile),
// pasang event logout, dan toggle menu mobile (aria-expanded + ikon).
function renderNavigation() {
  const loggedIn = isLoggedIn();
  const role = getRole() ?? '';
  const userName = localStorage.getItem('userName') ?? '';

  // Desktop nav
  document.querySelector('#guest-nav')?.classList.toggle('hidden', loggedIn);
  document.querySelector('#user-nav')?.classList.toggle('hidden', !loggedIn);
  document.querySelector('#studio-link')?.classList.toggle('hidden', !isCreator());
  document.querySelectorAll('#user-name, #user-name-mobile').forEach(el => (el.textContent = userName));
  document.querySelectorAll('#user-role, #user-role-mobile').forEach(el => (el.textContent = role));

  // Mobile nav
  document.querySelector('#guest-nav-mobile')?.classList.toggle('hidden', loggedIn);
  document.querySelector('#user-nav-mobile')?.classList.toggle('hidden', !loggedIn);
  document.querySelector('#studio-link-mobile')?.classList.toggle('hidden', !isCreator());
}

document.querySelector('#logout-btn')?.addEventListener('click', event => {
  setBusy(event.currentTarget, true, 'Keluar...');
  logout();
});

document.querySelector('#logout-btn-mobile')?.addEventListener('click', event => {
  setBusy(event.currentTarget, true, 'Keluar...');
  logout();
});


renderNavigation();

const navToggle = document.querySelector('#nav-toggle');
const navMenu = document.querySelector('#nav-menu');
const iconMenuOpen = document.querySelector('.icon-menu-open');
const iconMenuClose = document.querySelector('.icon-menu-close');

if (navToggle && navMenu) {
  navToggle.addEventListener('click', () => {
    const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
    navToggle.setAttribute('aria-expanded', String(!isExpanded));
    navToggle.setAttribute('aria-label', isExpanded ? 'Buka navigasi' : 'Tutup navigasi');
    navMenu.classList.toggle('hidden');
    iconMenuOpen?.classList.toggle('hidden');
    iconMenuClose?.classList.toggle('hidden');
  });
}

