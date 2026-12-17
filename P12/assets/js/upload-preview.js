(() => {
  'use strict';

  const MAX_BYTES = 2 * 1024 * 1024; // 2 MB
  const ALLOWED_TYPES = ['image/jpeg', 'image/png'];

  function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
  }

  function initUploadPreview() {
    const fileInput = document.getElementById('pas_foto');
    const previewImg = document.getElementById('foto-preview-img');
    const placeholder = document.getElementById('foto-preview-placeholder');
    const feedback = document.getElementById('foto-client-feedback');
    const metaText = document.getElementById('foto-file-meta');
    const resetBtn = document.getElementById('foto-reset-btn');

    if (!fileInput || !previewImg) return;

    const initialSrc = previewImg.getAttribute('data-initial-src') || '';
    let activeObjectUrl = null;

    function revokeActiveUrl() {
      if (activeObjectUrl) {
        URL.revokeObjectURL(activeObjectUrl);
        activeObjectUrl = null;
      }
    }

    function showInitialState() {
      revokeActiveUrl();
      if (initialSrc) {
        previewImg.src = initialSrc;
        previewImg.classList.remove('d-none');
        if (placeholder) placeholder.classList.add('d-none');
      } else {
        previewImg.removeAttribute('src');
        previewImg.classList.add('d-none');
        if (placeholder) placeholder.classList.remove('d-none');
      }
      if (metaText) metaText.textContent = '';
      if (resetBtn) resetBtn.classList.add('d-none');
    }

    function setFeedback(message, isError) {
      if (!feedback) return;
      if (!message) {
        feedback.textContent = '';
        feedback.classList.add('d-none');
        feedback.classList.remove('text-danger', 'text-success');
        return;
      }
      feedback.textContent = message;
      feedback.classList.remove('d-none', 'text-danger', 'text-success');
      feedback.classList.add(isError ? 'text-danger' : 'text-success');
    }

    fileInput.addEventListener('change', () => {
      const file = fileInput.files && fileInput.files[0];

      if (!file) {
        fileInput.setCustomValidity('');
        setFeedback('', false);
        showInitialState();
        return;
      }

      if (!ALLOWED_TYPES.includes(file.type)) {
        const msg = 'Format file tidak didukung. Gunakan foto berformat JPG atau PNG.';
        fileInput.setCustomValidity(msg);
        fileInput.classList.add('is-invalid');
        setFeedback(msg, true);
        showInitialState();
        return;
      }

      if (file.size > MAX_BYTES) {
        const msg = `Ukuran file (${formatBytes(file.size)}) melebihi batas maksimal 2 MB.`;
        fileInput.setCustomValidity(msg);
        fileInput.classList.add('is-invalid');
        setFeedback(msg, true);
        showInitialState();
        return;
      }

      fileInput.setCustomValidity('');
      fileInput.classList.remove('is-invalid');
      setFeedback('Foto siap diunggah.', false);

      revokeActiveUrl();
      activeObjectUrl = URL.createObjectURL(file);
      previewImg.src = activeObjectUrl;
      previewImg.classList.remove('d-none');
      if (placeholder) placeholder.classList.add('d-none');

      if (metaText) {
        metaText.textContent = `${file.name} (${formatBytes(file.size)})`;
      }
      if (resetBtn) {
        resetBtn.classList.remove('d-none');
      }
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        fileInput.value = '';
        fileInput.setCustomValidity('');
        fileInput.classList.remove('is-invalid');
        setFeedback('', false);
        showInitialState();
      });
    }

    window.addEventListener('beforeunload', revokeActiveUrl);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initUploadPreview);
  } else {
    initUploadPreview();
  }
})();
