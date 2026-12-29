// === TAUTAN BERBAGI (PUBLIK) ===
// Alur: submit token -> GET /api/share/{token} (tanpa login) -> tampilkan
// judul, jenis, cover. Token kedaluwarsa / dicabut / tidak ada -> 404.
const shareForm = document.querySelector('#share-form');
const shareMessage = document.querySelector('#share-message');
const shareResult = document.querySelector('#share-result');
const shareThumb = document.querySelector('#share-thumb');
const shareTitle = document.querySelector('#share-title');
const shareMeta = document.querySelector('#share-meta');
const shareDesc = document.querySelector('#share-desc');

// Izinkan token ditempel langsung atau URL lengkap share-nya.
function extractToken(value) {
  const trimmed = value.trim();
  if (!trimmed) return '';
  // Kalau user menempel URL, ambil bagian setelah /share/.
  const match = trimmed.match(/\/share\/([A-Za-z0-9]+)/);
  return match ? match[1] : trimmed;
}

function renderShare(media) {
  shareResult.classList.remove('hidden');
  shareTitle.textContent = media.title;
  shareMeta.textContent = mediaMeta(media);
  shareDesc.textContent = media.description ?? '';

  shareThumb.replaceChildren();
  if (media.thumbnail_url) {
    const img = document.createElement('img');
    img.className = 'share-thumb-img';
    img.src = media.thumbnail_url;
    img.alt = `Sampul ${media.title}`;
    img.width = 320;
    img.height = 180;
    shareThumb.append(img);
  } else {
    const empty = document.createElement('div');
    empty.className = 'share-thumb-img thumb-empty';
    empty.textContent = 'Belum ada thumbnail';
    shareThumb.append(empty);
  }
}

async function submitShare(event) {
  event.preventDefault();
  const token = extractToken(shareForm.token.value);

  shareMessage.textContent = '';
  shareMessage.className = 'message';
  shareResult.classList.add('hidden');

  try {
    const result = await apiFetch(`/share/${encodeURIComponent(token)}`, { auth: false });
    renderShare(result.data);
  } catch (error) {
    shareMessage.textContent = error.status === 404
      ? 'Tautan tidak tersedia atau sudah tidak berlaku.'
      : errorMessage(error);
    shareMessage.className = 'message error';
  }
}

shareForm.addEventListener('submit', submitShare);

// Kalau URL punya ?token=..., langsung buka tanpa perlu submit manual.
const urlToken = new URLSearchParams(location.search).get('token');
if (urlToken) {
  shareForm.token.value = urlToken;
  submitShare(new Event('submit'));
}
