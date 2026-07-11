/**
 * Ziyaretçi arayüzü — bağımlılıksız, ilerlemeli iyileştirme (progressive enhancement).
 * JavaScript kapalıyken de her sayfa tam işlevlidir.
 */
(function () {
  'use strict';

  /* -------------------------------------------------------------
   * Mobil menü
   * ----------------------------------------------------------- */
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('primary-nav');

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      const isOpen = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(isOpen));
    });

    // Close when clicking outside the menu
    document.addEventListener('click', function (event) {
      if (!nav.classList.contains('is-open')) return;
      if (nav.contains(event.target) || toggle.contains(event.target)) return;

      nav.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && nav.classList.contains('is-open')) {
        nav.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      }
    });
  }

  /* -------------------------------------------------------------
   * "Atıfı kopyala" — IEEE biçimli düz metni panoya alır
   * ----------------------------------------------------------- */
  document.querySelectorAll('.pub__copy').forEach(function (button) {
    button.addEventListener('click', async function () {
      const citation = button.dataset.citation || '';
      const original = button.textContent;

      try {
        // The Clipboard API only works in a secure context (https / localhost)
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(citation);
        } else {
          fallbackCopy(citation);
        }
        button.textContent = 'Kopyalandı ✓';
        button.classList.add('is-copied');
      } catch (error) {
        button.textContent = 'Kopyalanamadı';
      }

      setTimeout(function () {
        button.textContent = original;
        button.classList.remove('is-copied');
      }, 2000);
    });
  });

  function fallbackCopy(text) {
    const area = document.createElement('textarea');
    area.value = text;
    area.setAttribute('readonly', '');
    area.style.position = 'absolute';
    area.style.left = '-9999px';

    document.body.appendChild(area);
    area.select();
    document.execCommand('copy');
    document.body.removeChild(area);
  }

  /* -------------------------------------------------------------
   * Yetenek barları — görünür olunca doldur
   * ----------------------------------------------------------- */
  const tracks = document.querySelectorAll('.skill-bar__track');

  if (tracks.length > 0) {
    if (!('IntersectionObserver' in window)) {
      // If not supported, show directly
      tracks.forEach(function (track) { track.classList.add('is-visible'); });
      return;
    }

    const observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;

        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.25 });

    tracks.forEach(function (track) { observer.observe(track); });
  }
})();
