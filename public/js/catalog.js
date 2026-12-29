// === KATALOG PUBLIK ===
// Alur: getMedia() fetch /api/media (tanpa login) -> render kartu + pagination.
// Ada 4 state yang saling eksklusif: loading, error, empty, dan cards.
// Fungsi getMedia() yang mengatur state mana yang tampil.
const cardsContainer = document.querySelector('#cards-container');
const loadingContainer = document.querySelector('#loading-container');
const errorContainer = document.querySelector('#error-container');
const emptyContainer = document.querySelector('#empty-container');
const searchInput = document.querySelector('#search');
const clearSearchBtn = document.querySelector('#btn-clear-search');
const refreshBtn = document.querySelector('#btn-refresh');
const retryBtn = document.querySelector('#retry-btn');
const resetFiltersBtn = document.querySelector('#btn-reset-filters');
const resultCounter = document.querySelector('#result-counter');
const statTotal = document.querySelector('#stat-total');
const pagination = document.querySelector('#pagination');

let currentQuery = { page: 1, search: '' };

async function getMedia(page = 1, search = currentQuery.search) {
  currentQuery = { page, search };
  const params = new URLSearchParams({ page });
  if (search) params.set('search', search);

  // Show loading
  cardsContainer.classList.add('hidden');
  errorContainer.classList.add('hidden');
  emptyContainer.classList.add('hidden');
  loadingContainer.classList.remove('hidden');
  pagination.classList.add('hidden');
  resultCounter.textContent = 'Memuat data...';
  statTotal.textContent = '-';
  clearSearchBtn.classList.toggle('hidden', !search);

  try {
    const result = await apiFetch(`/media?${params}`, { auth: false });

    // Hide loading
    loadingContainer.classList.add('hidden');

    // Update stats
    statTotal.textContent = result.meta.total;
    resultCounter.textContent = `Menampilkan ${result.data.length} dari ${result.meta.total} media`;

    if (result.data.length === 0) {
      emptyContainer.classList.remove('hidden');
      return;
    }

    // Render cards
    cardsContainer.classList.remove('hidden');
    cardsContainer.replaceChildren(...result.data.map((media, index) => renderMediaCard(media, index)));

    // Render pagination
    renderPagination(pagination, result.meta, p => getMedia(p));

  } catch (error) {
    loadingContainer.classList.add('hidden');
    errorContainer.classList.remove('hidden');
    document.querySelector('#error-message-text').textContent = `Gagal memuat katalog: ${errorMessage(error)}`;
  }
}

function renderMediaCard(media, index) {
  const card = document.createElement('article');
  card.className = 'media-card';

  const figure = document.createElement('div');
  figure.className = 'media-thumb-wrapper';
  
  const thumbnail = createThumbnail(media, 'media-thumb');
  if (thumbnail instanceof HTMLImageElement) thumbnail.loading = 'lazy';

  const typeTag = document.createElement('span');
  typeTag.className = 'media-type-badge';
  typeTag.textContent = TYPE_LABELS[media.type] ?? media.type;
  
  figure.append(thumbnail, typeTag);

  const body = document.createElement('div');
  body.className = 'media-body';

  const title = document.createElement('h3');
  title.className = 'media-title';
  title.textContent = media.title;

  const meta = document.createElement('p');
  meta.className = 'media-meta';
  meta.textContent = mediaMeta(media);

  body.append(title, meta);

  if (media.description) {
    const description = document.createElement('p');
    description.className = 'media-desc';
    description.textContent = media.description;
    body.append(description);
  }

  if (media.creator) {
    const creator = document.createElement('div');
    creator.className = 'media-creator';
    creator.textContent = `Creator: ${media.creator.name}`;
    body.append(creator);
  }

  // Tombol buat tautan berbagi, hanya tampil kalau sudah login.
  if (isLoggedIn()) {
    const shareBtn = document.createElement('button');
    shareBtn.type = 'button';
    shareBtn.className = 'btn btn-sm btn-secondary share-btn';
    shareBtn.textContent = 'Buat tautan';
    shareBtn.setAttribute('aria-label', `Buat tautan berbagi untuk ${media.title}`);
    shareBtn.addEventListener('click', () => createShareLink(media, shareBtn));
    body.append(shareBtn);
  }

  card.append(figure, body);
  return card;
}

// Buat tautan berbagi untuk satu media. Token & kedaluwarsa dibuat backend.
async function createShareLink(media, button) {
  setBusy(button, true, 'Membuat...');

  try {
    const result = await apiFetch(`/media/${media.id}/links`, { method: 'POST' });
    const url = result.data.share_url;
    try {
      await navigator.clipboard.writeText(url);
      showMessage(linksMessage, `Tautan untuk "${media.title}" tersalin ke clipboard.`, 'success');
    } catch {
      showMessage(linksMessage, `Tautan untuk "${media.title}": ${url}`, 'success');
    }
    // Refresh daftar tautan di bawah katalog.
    if (typeof loadLinks === 'function') loadLinks();
  } catch (error) {
    if (error.handled) return;
    showMessage(linksMessage, `Gagal membuat tautan: ${errorMessage(error)}`, 'error');
  } finally {
    setBusy(button, false);
  }
}

// Search functionality
searchInput.addEventListener('input', () => {
  clearSearchBtn.classList.toggle('hidden', !searchInput.value);
});

clearSearchBtn.addEventListener('click', () => {
  searchInput.value = '';
  clearSearchBtn.classList.add('hidden');
  getMedia(1, '');
});

searchInput.addEventListener('keydown', (e) => {
  if (e.key === 'Enter') {
    e.preventDefault();
    getMedia(1, searchInput.value.trim());
  }
});

refreshBtn.addEventListener('click', () => getMedia(currentQuery.page, currentQuery.search));
retryBtn.addEventListener('click', () => getMedia(currentQuery.page, currentQuery.search));
resetFiltersBtn.addEventListener('click', () => {
  searchInput.value = '';
  clearSearchBtn.classList.add('hidden');
  getMedia(1, '');
});


// Initial load
getMedia();
