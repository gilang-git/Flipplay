// === MEDIA HELPERS ===
// Fungsi reusable buat render thumbnail, label jenis, meta, dan pagination.
// Dipakai bareng catalog.js (katalog publik) dan studio.js (konten saya).
const TYPE_LABELS = { movie: 'Film', series: 'Serial' };

function createThumbnail(media, className) {
  if (!media.thumbnail_url) {
    const empty = document.createElement('div');
    empty.className = `${className} thumb-empty`;
    empty.textContent = 'Belum ada thumbnail';
    return empty;
  }

  const img = document.createElement('img');
  img.className = className;
  img.src = media.thumbnail_url;
  img.alt = `Thumbnail ${media.title}`;
  img.width = 320;
  img.height = 180;
  img.loading = 'lazy';
  return img;
}

function createTypeTag(type) {
  const tag = document.createElement('span');
  tag.className = `type-tag ${type}`;
  tag.textContent = TYPE_LABELS[type] ?? type;
  return tag;
}

function mediaMeta(media) {
  return [media.genre, media.release_year].filter(Boolean).join(' · ');
}

function renderPagination(container, meta, onPage) {
  container.replaceChildren();
  if (meta.last_page <= 1) return;

  const makeButton = (label, page) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'secondary';
    button.textContent = label;
    button.addEventListener('click', () => onPage(page));
    return button;
  };

  const info = document.createElement('span');
  info.textContent = `Halaman ${meta.current_page} dari ${meta.last_page}`;

  if (meta.current_page > 1) container.append(makeButton('Sebelumnya', meta.current_page - 1));
  container.append(info);
  if (meta.current_page < meta.last_page) container.append(makeButton('Berikutnya', meta.current_page + 1));
}
