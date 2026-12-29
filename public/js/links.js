// === TAUTAN BERBAGI (MILIK PENGGUNA) ===
// Hanya jalan kalau sudah login. Alur:
// - loadLinks(): GET /api/media-links -> render daftar (termasuk yang kedaluwarsa).
// - Tombol "Cabut" -> DELETE /api/media-links/{id} -> reload daftar.
// - Tombol "Salin" -> salin URL share ke clipboard.
const linksList = document.querySelector('#links-list');
const linksMessage = document.querySelector('#links-message');
const linksLoading = document.querySelector('#links-loading');
const linksError = document.querySelector('#links-error');
const linksErrorText = document.querySelector('#links-error-text');
const linksRetryBtn = document.querySelector('#links-retry-btn');

const STATUS_LABELS = {
  active: 'Aktif',
  expired: 'Kedaluwarsa',
  revoked: 'Dicabut',
};

function renderLinkItem(link) {
  const item = document.createElement('li');
  item.className = 'studio-item';

  const info = document.createElement('div');
  info.className = 'studio-info';

  const title = document.createElement('h3');
  title.textContent = link.media?.title ?? 'Media tidak ditemukan';

  const meta = document.createElement('p');
  meta.className = 'media-meta';
  const expired = new Date(link.expires_at);
  meta.textContent = `Berlaku sampai ${expired.toLocaleString('id-ID')} · ${STATUS_LABELS[link.status] ?? link.status}`;

  const url = document.createElement('p');
  url.className = 'share-url';
  url.textContent = link.share_url;

  info.append(title, meta, url);

  const actions = document.createElement('div');
  actions.className = 'studio-actions';

  const copyBtn = document.createElement('button');
  copyBtn.type = 'button';
  copyBtn.className = 'secondary';
  copyBtn.textContent = 'Salin';
  copyBtn.setAttribute('aria-label', `Salin tautan ${link.media?.title ?? ''}`);
  copyBtn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(link.share_url);
      copyBtn.textContent = 'Tersalin';
      setTimeout(() => (copyBtn.textContent = 'Salin'), 1500);
    } catch {
      showMessage(linksMessage, 'Gagal menyalin. Salin manual dari teks di atas.', 'error');
    }
  });

  const revokeBtn = document.createElement('button');
  revokeBtn.type = 'button';
  revokeBtn.className = 'danger';
  revokeBtn.textContent = 'Cabut';
  revokeBtn.setAttribute('aria-label', `Cabut tautan ${link.media?.title ?? ''}`);
  revokeBtn.disabled = link.status === 'revoked';
  revokeBtn.addEventListener('click', () => revokeLink(link, revokeBtn));

  actions.append(copyBtn, revokeBtn);
  item.append(info, actions);
  return item;
}

async function revokeLink(link, button) {
  if (!confirm(`Cabut tautan "${link.media?.title}"? Tautan tidak bisa dibuka lagi.`)) return;

  setBusy(button, true, 'Mencabut...');
  showMessage(linksMessage, '');

  try {
    await apiFetch(`/media-links/${link.id}`, { method: 'DELETE' });
    showMessage(linksMessage, `Tautan "${link.media?.title}" berhasil dicabut.`, 'success');
    loadLinks();
  } catch (error) {
    if (error.handled) return;
    setBusy(button, false);
    showMessage(linksMessage, `Gagal mencabut: ${errorMessage(error)}`, 'error');
  }
}

async function loadLinks() {
  linksList.replaceChildren();
  linksError.classList.add('hidden');
  linksMessage.textContent = '';
  linksLoading.classList.remove('hidden');

  try {
    const result = await apiFetch('/media-links');
    linksLoading.classList.add('hidden');

    if (result.data.length === 0) {
      showMessage(linksMessage, 'Kamu belum punya tautan berbagi. Pilih media di katalog untuk membuatnya.', 'status');
      return;
    }

    linksList.replaceChildren(...result.data.map(renderLinkItem));
  } catch (error) {
    if (error.handled) return;
    linksLoading.classList.add('hidden');
    linksError.classList.remove('hidden');
    linksErrorText.textContent = `Gagal memuat tautan: ${errorMessage(error)}`;
  }
}

linksRetryBtn.addEventListener('click', loadLinks);

// Daftar tautan hanya relevan kalau sudah login.
if (isLoggedIn()) loadLinks();
