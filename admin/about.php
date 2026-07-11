<?php
/**
 * Hakkımda — metin bölümleri ve şablondaki sabit görsel yuvaları.
 *
 * Her yuva (pozisyon) src/ImageProcessor.php::PRESETS içinde tanımlı bir
 * boyut/kırpma kuralına bağlıdır; yüklenen görsel otomatik olarak o boyuta
 * getirilir. Böylece admin, tasarımı bozmadan görsel değiştirebilir.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\ImageProcessor;
use App\Model\About;
use App\Sanitizer;

$about = new About();

/** Şablonda gerçekten kullanılan yuvalar (about_inline serbest kullanım içindir). */
$slots = ['about_hero', 'about_right_top', 'about_left_block', 'about_inline'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_section') {
        $id = (int) ($_POST['id'] ?? 0);
        $about->update($id, [
            'title'   => Sanitizer::text($_POST['title'] ?? '', 180),
            'content' => Sanitizer::richHtml((string) ($_POST['content'] ?? '')),
        ]);
        Flash::success('Section updated.');

    } elseif ($action === 'upload_image') {
        $position = (string) ($_POST['position'] ?? '');

        if (!in_array($position, $slots, true)) {
            Flash::error('Invalid image position.');
        } else {
            try {
                $result = ImageProcessor::handleUpload($_FILES['image'] ?? [], $position, 'about');

                // Her yuva tek görsel taşır: öncekini değiştir
                if ($existing = $about->imageAt($position)) {
                    ImageProcessor::delete($existing['file_path']);
                    $about->deleteImage((int) $existing['id']);
                }

                $about->addImage(
                    $position,
                    $result['path'],
                    Sanitizer::text($_POST['alt_text'] ?? '', 200),
                    $result['width'],
                    $result['height']
                );
                Flash::success('Image uploaded and processed to ' . $result['width'] . '×' . $result['height'] . ' pixels.');
            } catch (RuntimeException $e) {
                Flash::error($e->getMessage());
            }
        }

    } elseif ($action === 'delete_image') {
        $image = $about->findImage((int) ($_POST['id'] ?? 0));

        if ($image !== null) {
            ImageProcessor::delete($image['file_path']);
            $about->deleteImage((int) $image['id']);
            Flash::success('Image deleted.');
        }
    }

    redirect('admin/about.php');
}

$sections = $about->sections();

$adminTitle = 'About';
require __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <h2 class="panel__title">Image Slots</h2>
  <p class="panel__lede">
    Each slot has a fixed target size; your uploaded image is cropped from the center
    and automatically resized to fit (PHP GD).
  </p>

  <div class="slot-grid">
    <?php foreach ($slots as $position): ?>
      <?php
        $preset  = ImageProcessor::PRESETS[$position];
        $current = $about->imageAt($position);
      ?>
      <article class="slot">
        <header class="slot__head">
          <h3 class="slot__title"><?= e($preset['label']) ?></h3>
          <span class="slot__size">
            <?= (int) $preset['w'] ?>×<?= $preset['h'] > 0 ? (int) $preset['h'] : 'auto' ?>
            · <?= $preset['mode'] === 'crop' ? 'cropped' : 'scaled' ?>
          </span>
        </header>

        <div class="slot__preview">
          <?php if ($current): ?>
            <img src="<?= e(upload($current['file_path'])) ?>" alt="<?= e($current['alt_text']) ?>">
          <?php else: ?>
            <span class="slot__empty">No image</span>
          <?php endif; ?>
        </div>

        <form class="form slot__form" method="post" action="<?= url('admin/about.php') ?>" enctype="multipart/form-data">
          <?= App\Csrf::field() ?>
          <input type="hidden" name="action" value="upload_image">
          <input type="hidden" name="position" value="<?= e($position) ?>">

          <div class="form__field">
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required>
          </div>
          <div class="form__field">
            <input type="text" name="alt_text" maxlength="200" placeholder="Alt text (accessibility)"
                   value="<?= e($current['alt_text'] ?? '') ?>">
          </div>

          <button class="btn btn--primary btn--sm btn--block" type="submit">
            <?= $current ? 'Replace' : 'Upload' ?>
          </button>
        </form>

        <?php if ($current): ?>
          <form method="post" action="<?= url('admin/about.php') ?>" data-confirm="Delete this image?">
            <?= App\Csrf::field() ?>
            <input type="hidden" name="action" value="delete_image">
            <input type="hidden" name="id" value="<?= (int) $current['id'] ?>">
            <button class="btn btn--danger btn--sm btn--block" type="submit">Delete</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<?php foreach ($sections as $section): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($section['title']) ?>
      <span class="muted mono">(<?= e($section['section_key']) ?>)</span>
    </h2>

    <form class="form" method="post" action="<?= url('admin/about.php') ?>" data-editor-form>
      <?= App\Csrf::field() ?>
      <input type="hidden" name="action" value="save_section">
      <input type="hidden" name="id" value="<?= (int) $section['id'] ?>">

      <div class="form__field">
        <label for="title-<?= (int) $section['id'] ?>">Title</label>
        <input type="text" id="title-<?= (int) $section['id'] ?>" name="title" maxlength="180"
               value="<?= e($section['title']) ?>">
      </div>

      <div class="form__field">
        <label for="content-<?= (int) $section['id'] ?>">Content</label>
        <textarea id="content-<?= (int) $section['id'] ?>" name="content" class="editor-rich"
                  rows="12"><?= e($section['content']) ?></textarea>
      </div>

      <button class="btn btn--primary" type="submit">Save section</button>
    </form>
  </section>
<?php endforeach; ?>

<?php
$editorSelector = 'textarea.editor-rich';
$editorMode     = 'rich';
require __DIR__ . '/includes/tinymce.php';

require __DIR__ . '/includes/footer.php';
?>
