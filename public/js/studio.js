// === CREATOR STUDIO ===
// Alur: guard.js sudah cek login + role creator sebelum file ini jalan.
// Form submit -> POST /api/studio/media (atau POST + _method=PATCH saat edit)
// -> sukses: reset form + reload daftar. Gagal 422: tampilkan error per field.
const mediaForm = document.querySelector('#media-form');
const submitBtn = document.querySelector('#submit-btn');
const cancelEditBtn = document.querySelector('#cancel-edit-btn');
const formHeading = document.querySelector('#form-heading');
const formMessage = document.querySelector('#form-message');
const studioStatus = document.querySelector('#studio-status');
const listMessage = document.querySelector('#list-message');
const studioList = document.querySelector('#studio-list');
const accessMessage = document.querySelector('#access-message');
const thumbnailInput = document.querySelector('#thumbnail');
const thumbnailPreview = document.querySelector('#thumbnail-preview');

let editingMedia = null;
let currentPage = 1;
let previewUrl = null;

function showAccessDenied(error) {
  accessMessage.textContent = `Akses ditolak (403): ${error.message}. Login dengan akun creator untuk mengelola konten.`;
  accessMessage.classList.remove('hidden');
  mediaForm.querySelectorAll('input, select, textarea, button').forEach(el => (el.disabled = true));
}

async function loadStudio(page = currentPage) {
  currentPage = page;
  showMessage(studioStatus, 'Memuat konten kamu...', 'status loading');
  studioList.setAttribute('aria-busy', 'true');

  try {
    const result = await apiFetch(`/studio/media?page=${page}`);

    if (result.data.length === 0 && result.meta.current_page > 1) {
      return loadStudio(result.meta.last_page);
    }

    studioList.replaceChildren(...result.data.map(renderStudioItem));
    renderPagination(document.querySelector('#studio-pagination'), result.meta, loadStudio);
    showMessage(studioStatus, result.data.length ? '' : 'Kamu belum punya konten. Tambahkan lewat form Tambah Konten.', 'status');
  } catch (error) {
    if (error.handled) return;
    studioList.replaceChildren();
    if (error.status === 403) {
      showAccessDenied(error);
      showMessage(studioStatus, 'Daftar konten tidak bisa dimuat karena akun ini bukan creator.', 'status error');
    } else {
      showMessage(studioStatus, `Gagal memuat konten: ${errorMessage(error)}`, 'status error');
    }
  } finally {
    studioList.removeAttribute('aria-busy');
  }
}

function renderStudioItem(media) {
  const item = document.createElement('li');
  item.className = 'studio-item';

  const info = document.createElement('div');
  info.className = 'studio-info';

  const title = document.createElement('h3');
  title.textContent = media.title;

  const meta = document.createElement('p');
  meta.className = 'media-meta';
  meta.append(createTypeTag(media.type), ` ${mediaMeta(media)}`);

  info.append(title, meta);

  if (media.thumbnail_url) {
    const fileLink = document.createElement('a');
    fileLink.href = media.thumbnail_url;
    fileLink.target = '_blank';
    fileLink.rel = 'noopener';
    fileLink.className = 'file-link';
    fileLink.textContent = 'Buka file thumbnail';
    fileLink.title = media.thumbnail_url;
    info.append(fileLink);
  }

  const actions = document.createElement('div');
  actions.className = 'studio-actions';

  const editBtn = document.createElement('button');
  editBtn.type = 'button';
  editBtn.className = 'secondary';
  editBtn.textContent = 'Edit';
  editBtn.setAttribute('aria-label', `Edit ${media.title}`);
  editBtn.addEventListener('click', () => startEdit(media));

  const deleteBtn = document.createElement('button');
  deleteBtn.type = 'button';
  deleteBtn.className = 'danger';
  deleteBtn.textContent = 'Hapus';
  deleteBtn.setAttribute('aria-label', `Hapus ${media.title}`);
  deleteBtn.addEventListener('click', () => deleteMedia(media, deleteBtn));

  actions.append(editBtn, deleteBtn);
  item.append(createThumbnail(media, 'studio-thumb'), info, actions);
  return item;
}

function setPreview(src) {
  if (previewUrl) URL.revokeObjectURL(previewUrl);
  previewUrl = null;
  thumbnailPreview.classList.toggle('hidden', !src);
  if (src) thumbnailPreview.src = src;
  else thumbnailPreview.removeAttribute('src');
}

function startEdit(media) {
  editingMedia = media;
  clearFieldErrors(mediaForm);
  showMessage(formMessage, '');

  mediaForm.title.value = media.title;
  mediaForm.type.value = media.type;
  mediaForm.genre.value = media.genre;
  mediaForm.release_year.value = media.release_year;
  mediaForm.description.value = media.description ?? '';
  thumbnailInput.value = '';
  setPreview(media.thumbnail_url);

  formHeading.textContent = `Ubah Konten: ${media.title}`;
  submitBtn.textContent = 'Simpan Perubahan';
  cancelEditBtn.classList.remove('hidden');
  mediaForm.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  mediaForm.title.focus({ preventScroll: true });
}

function resetForm() {
  editingMedia = null;
  mediaForm.reset();
  clearFieldErrors(mediaForm);
  setPreview(null);
  formHeading.textContent = 'Tambah Konten';
  submitBtn.textContent = 'Simpan Konten';
  cancelEditBtn.classList.add('hidden');
}

async function submitMedia(event) {
  event.preventDefault();

  const isEdit = Boolean(editingMedia);
  const formData = new FormData(mediaForm);
  if (!formData.get('thumbnail')?.size) formData.delete('thumbnail');
  if (isEdit) formData.append('_method', 'PATCH');

  setBusy(submitBtn, true, isEdit ? 'Menyimpan perubahan...' : 'Mengunggah...');
  cancelEditBtn.disabled = true;
  showMessage(formMessage, '');
  clearFieldErrors(mediaForm);

  try {
    const endpoint = isEdit ? `/studio/media/${editingMedia.id}` : '/studio/media';
    const result = await apiFetch(endpoint, { method: 'POST', body: formData });

    resetForm();
    showMessage(
      formMessage,
      `Konten "${result.data.title}" berhasil ${isEdit ? 'diperbarui' : 'ditambahkan'} dan sudah tampil di katalog.`,
      'success',
    );
    loadStudio(isEdit ? currentPage : 1);
  } catch (error) {
    if (error.handled) return;
    if (error.status === 422) {
      showFieldErrors(mediaForm, error.body.errors);
      showMessage(formMessage, 'Periksa kembali isian yang ditandai.', 'error');
    } else if (error.status === 403) {
      showMessage(formMessage, `Akses ditolak (403): ${error.message}.`, 'error');
    } else if (error.status === 404) {
      showMessage(formMessage, 'Konten tidak ditemukan, mungkin sudah dihapus.', 'error');
      resetForm();
      loadStudio();
    } else {
      showMessage(formMessage, `Gagal menyimpan: ${errorMessage(error)}`, 'error');
    }
  } finally {
    setBusy(submitBtn, false);
    submitBtn.textContent = editingMedia ? 'Simpan Perubahan' : 'Simpan Konten';
    cancelEditBtn.disabled = false;
  }
}

async function deleteMedia(media, button) {
  if (!confirm(`Hapus "${media.title}"? Konten dan thumbnail-nya akan dihapus permanen.`)) return;

  setBusy(button, true, 'Menghapus...');
  showMessage(listMessage, '');

  try {
    await apiFetch(`/studio/media/${media.id}`, { method: 'DELETE' });
    if (editingMedia?.id === media.id) resetForm();
    showMessage(listMessage, `Konten "${media.title}" berhasil dihapus.`, 'success');
    loadStudio();
  } catch (error) {
    if (error.handled) return;
    setBusy(button, false);
    const text = error.status === 403
      ? `Akses ditolak (403): ${error.message}.`
      : error.status === 404
        ? 'Konten tidak ditemukan, mungkin sudah dihapus.'
        : `Gagal menghapus: ${errorMessage(error)}`;
    showMessage(listMessage, text, 'error');
    if (error.status === 404) loadStudio();
  }
}

thumbnailInput.addEventListener('change', () => {
  const file = thumbnailInput.files[0];
  if (!file) return setPreview(editingMedia?.thumbnail_url ?? null);
  setPreview(null);
  previewUrl = URL.createObjectURL(file);
  thumbnailPreview.src = previewUrl;
  thumbnailPreview.classList.remove('hidden');
});

mediaForm.addEventListener('submit', submitMedia);
cancelEditBtn.addEventListener('click', () => {
  resetForm();
  showMessage(formMessage, '');
});

if (isCreator()) loadStudio();
