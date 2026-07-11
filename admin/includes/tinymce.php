<?php
/**
 * TinyMCE 7 (GPL) — CDN üzerinden, API anahtarı gerektirmez.
 *
 * Değişkenler:
 *   $editorSelector  CSS seçici (varsayılan: 'textarea.editor-rich')
 *   $editorMode      'rich'  → ham HTML + LaTeX + kod bloğu (Blog)
 *                    'basic' → yalnızca temel biçimlendirme (Aktiviteler)
 *
 * LaTeX notu: entity_encoding 'raw' bırakılır; böylece Türkçe karakterler ve
 * $…$ / $$…$$ ifadeleri HTML varlıklarına dönüştürülmez. TinyMCE yalnızca
 * zorunlu olan &, <, > karakterlerini kaçırır — bunları tarayıcı DOM'a geri
 * çözdüğü için MathJax formülleri doğru okur.
 */
declare(strict_types=1);

$editorSelector ??= 'textarea.editor-rich';
$editorMode     ??= 'rich';
?>
<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
  'use strict';

  const MODE = <?= json_encode($editorMode, JSON_THROW_ON_ERROR) ?>;
  const SELECTOR = <?= json_encode($editorSelector, JSON_THROW_ON_ERROR) ?>;

  const shared = {
    selector: SELECTOR,
    license_key: 'gpl',
    height: MODE === 'rich' ? 620 : 320,
    branding: false,
    promotion: false,
    convert_urls: false,
    entity_encoding: 'raw',
    content_style: [
      'body { font-family: -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 16px; line-height: 1.7; color: #16202b; }',
      'pre { background: #0b1f38; color: #e6edf3; padding: 1rem; border-radius: 6px; overflow-x: auto; }',
      'code { background: #f6f8fa; padding: .1em .35em; border-radius: 3px; }',
      'blockquote { border-left: 3px solid #1d4f91; margin-left: 0; padding-left: 1rem; color: #47566a; }'
    ].join('\n')
  };

  const rich = {
    plugins: 'code codesample link lists table image charmap searchreplace fullscreen visualblocks wordcount',
    toolbar: [
      'undo redo | blocks | bold italic | bullist numlist blockquote',
      'link image table codesample | latexInline latexDisplay | code fullscreen'
    ].join(' | '),
    menubar: 'edit insert format table view',
    // Raw HTML is allowed; the server sanitizes it with Sanitizer::richHtml().
    valid_elements: '*[*]',
    extended_valid_elements: 'iframe[src|width|height|frameborder|allowfullscreen|title|loading]',
    valid_children: '+body[style]',
    codesample_languages: [
      { text: 'Python', value: 'python' },
      { text: 'C/C++', value: 'cpp' },
      { text: 'MATLAB', value: 'matlab' },
      { text: 'Bash', value: 'bash' },
      { text: 'PHP', value: 'php' },
      { text: 'JavaScript', value: 'javascript' }
    ],
    setup: function (editor) {
      editor.ui.registry.addButton('latexInline', {
        text: '$x$',
        tooltip: 'Insert inline LaTeX',
        onAction: function () {
          const selected = editor.selection.getContent({ format: 'text' }) || 'E = mc^2';
          editor.insertContent('$' + selected + '$');
        }
      });

      editor.ui.registry.addButton('latexDisplay', {
        text: '$$x$$',
        tooltip: 'Insert block LaTeX',
        onAction: function () {
          const selected = editor.selection.getContent({ format: 'text' })
            || '\\sum_{i=1}^{n} x_i^2';
          editor.insertContent('<p>$$ ' + selected + ' $$</p>');
        }
      });
    }
  };

  const basic = {
    plugins: 'link lists code',
    toolbar: 'undo redo | bold italic | bullist numlist | link | code',
    menubar: false,
    // The Activities module supports only basic tags
    valid_elements: 'p,br,strong/b,em/i,u,ul,ol,li,a[href|target|rel],h3,h4,blockquote,code'
  };

  tinymce.init(Object.assign({}, shared, MODE === 'rich' ? rich : basic));

  // Do not submit the form before TinyMCE syncs the hidden textarea
  document.querySelectorAll('form[data-editor-form]').forEach(function (form) {
    form.addEventListener('submit', function () {
      if (window.tinymce) { tinymce.triggerSave(); }
    });
  });
})();
</script>
