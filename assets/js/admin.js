/**
 * Yönetim paneli — küçük yardımcılar.
 */
(function () {
  'use strict';

  /* Confirmation for irreversible actions such as delete.
     data-confirm="Metin" taşıyan her form gönderilmeden önce sorar. */
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  /* Slug suggestion from the title — unless the user has touched the slug field. */
  const title = document.getElementById('title');
  const slug = document.getElementById('slug');

  if (title && slug) {
    let touched = slug.value.trim() !== '';
    slug.addEventListener('input', function () { touched = true; });

    title.addEventListener('input', function () {
      if (touched) return;
      slug.value = slugify(title.value);
    });
  }

  function slugify(text) {
    const map = { 'ı': 'i', 'İ': 'i', 'ş': 's', 'Ş': 's', 'ğ': 'g', 'Ğ': 'g',
                  'ü': 'u', 'Ü': 'u', 'ö': 'o', 'Ö': 'o', 'ç': 'c', 'Ç': 'c' };

    return text
      .replace(/[ıİşŞğĞüÜöÖçÇ]/g, function (char) { return map[char]; })
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  /* Live preview when a file is selected */
  document.querySelectorAll('input[type="file"][accept*="image"]').forEach(function (input) {
    input.addEventListener('change', function () {
      const file = input.files && input.files[0];
      if (!file) return;

      const panel = input.closest('.panel, .slot');
      if (!panel) return;

      let preview = panel.querySelector('.image-preview img, .slot__preview img');

      if (!preview) {
        const holder = panel.querySelector('.slot__preview');
        if (!holder) return;

        holder.innerHTML = '';
        preview = document.createElement('img');
        holder.appendChild(preview);
      }
      preview.src = URL.createObjectURL(file);
      preview.addEventListener('load', function () { URL.revokeObjectURL(preview.src); }, { once: true });
    });
  });
})();
