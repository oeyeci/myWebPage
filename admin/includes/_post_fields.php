<?php
/**
 * Blog yazısı form alanları (ekle/düzenle ortak).
 *
 * Beklenen değişkenler:
 *   $data        array   Form değerleri
 *   $errors      array   Alan bazlı hatalar
 *   $formAction  string  Form action URL'i
 *   $submitLabel string
 *   $existingImage ?string
 */
declare(strict_types=1);

use App\Csrf;
use App\ImageProcessor;
?>
<form class="form admin-form" method="post" action="<?= e($formAction) ?>"
      enctype="multipart/form-data" data-editor-form>
  <?= Csrf::field() ?>

  <div class="admin-form__grid">

    <div class="admin-form__main">
      <div class="form__field">
        <label for="title">Title <span class="req">*</span></label>
        <input type="text" id="title" name="title" required maxlength="250"
               value="<?= e($data['title']) ?>" <?= isset($errors['title']) ? 'aria-invalid="true"' : '' ?>>
        <?php if (isset($errors['title'])): ?><p class="form__error"><?= e($errors['title']) ?></p><?php endif; ?>
      </div>

      <div class="form__field">
        <label for="excerpt">Excerpt</label>
        <textarea id="excerpt" name="excerpt" rows="2" maxlength="500"><?= e($data['excerpt']) ?></textarea>
        <p class="form__hint">Shown in the blog list and in search engine results. Generated from the content if left blank.</p>
      </div>

      <div class="form__field">
        <label for="content">Content <span class="req">*</span></label>
        <textarea id="content" name="content" class="editor-rich" rows="20"><?= e($data['content']) ?></textarea>
        <?php if (isset($errors['content'])): ?><p class="form__error"><?= e($errors['content']) ?></p><?php endif; ?>
        <p class="form__hint">
          Raw HTML is allowed. For math, write inline <code>$E=mc^2$</code> or
          block <code>$$\sum_{i=1}^{n} x_i$$</code> — MathJax renders it on the visitor side.
        </p>
      </div>

      <div class="latex-preview">
        <div class="latex-preview__head">
          <h3>LaTeX Preview</h3>
          <button class="btn btn--ghost btn--sm" type="button" id="preview-btn">Refresh preview</button>
        </div>
        <div class="latex-preview__body prose" id="preview-body">
          <p class="muted">You can check your formulas here before saving.</p>
        </div>
      </div>
    </div>

    <aside class="admin-form__side">
      <div class="panel panel--tight">
        <h3 class="panel__title">Publishing</h3>

        <div class="form__field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="draft"     <?= $data['status'] === 'draft' ? 'selected' : '' ?>>Draft</option>
            <option value="published" <?= $data['status'] === 'published' ? 'selected' : '' ?>>Published</option>
          </select>
        </div>

        <div class="form__field">
          <label for="published_at">Publish date</label>
          <input type="datetime-local" id="published_at" name="published_at"
                 value="<?= e(datetime_local($data['published_at'] ?: null)) ?>">
          <?php if (isset($errors['published_at'])): ?>
            <p class="form__error"><?= e($errors['published_at']) ?></p>
          <?php endif; ?>
        </div>

        <div class="form__field">
          <label for="slug">URL slug</label>
          <input type="text" id="slug" name="slug" maxlength="250" value="<?= e($data['slug']) ?>">
          <p class="form__hint">Generated from the title if left blank.</p>
        </div>
      </div>

      <div class="panel panel--tight">
        <h3 class="panel__title">Featured Image</h3>

        <?php if (!empty($existingImage)): ?>
          <figure class="image-preview">
            <img src="<?= e(upload($existingImage)) ?>" alt="Current featured image">
          </figure>
          <label class="checkbox">
            <input type="checkbox" name="remove_image" value="1">
            <span>Remove image</span>
          </label>
        <?php endif; ?>

        <div class="form__field">
          <label for="featured_image">
            <?= !empty($existingImage) ? 'Replace image' : 'Upload image' ?>
          </label>
          <input type="file" id="featured_image" name="featured_image" accept="image/jpeg,image/png,image/webp,image/gif">
          <p class="form__hint">
            Automatically cropped to <strong><?= ImageProcessor::PRESETS['blog_featured']['w'] ?>×<?= ImageProcessor::PRESETS['blog_featured']['h'] ?></strong>
            pixels. Up to <?= (int) (MAX_UPLOAD_BYTES / 1048576) ?> MB.
          </p>
        </div>
      </div>

      <div class="admin-form__actions">
        <button class="btn btn--primary btn--block" type="submit"><?= e($submitLabel) ?></button>
        <a class="btn btn--ghost btn--block" href="<?= url('admin/blog.php') ?>">Cancel</a>
      </div>
    </aside>
  </div>
</form>

<?php
$editorSelector = 'textarea.editor-rich';
$editorMode     = 'rich';
require __DIR__ . '/tinymce.php';
?>
<script>
/* LaTeX preview: takes the editor content and re-typesets it with MathJax. */
(function () {
  const button = document.getElementById('preview-btn');
  const target = document.getElementById('preview-body');
  if (!button || !target) return;

  button.addEventListener('click', function () {
    const editor = window.tinymce && tinymce.get('content');
    const html = editor ? editor.getContent() : document.getElementById('content').value;

    target.innerHTML = html || '<p class="muted">İçerik boş.</p>';

    if (window.MathJax && MathJax.typesetPromise) {
      MathJax.typesetClear([target]);
      MathJax.typesetPromise([target]).catch(function (err) {
        target.insertAdjacentHTML('afterbegin',
          '<div class="alert alert--error">MathJax hatası: ' + err.message + '</div>');
      });
    }
  });
})();
</script>
