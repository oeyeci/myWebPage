<?php
/**
 * Aktivite ekle / düzenle.
 *
 * Editör yalnızca temel HTML etiketlerini destekler (Sanitizer::basicHtml).
 * Görsel, activity_card presetine göre 800×500 piksele kırpılır.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\ImageProcessor;
use App\Model\Activity;
use App\Sanitizer;

$model = new Activity();

$id       = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$activity = $id > 0 ? $model->find($id) : null;

if ($id > 0 && $activity === null) {
    Flash::error('Activity not found.');
    redirect('admin/activities.php');
}

$data = [
    'title'         => $activity['title'] ?? '',
    'activity_type' => $activity['activity_type'] ?? 'conference',
    'description'   => $activity['description'] ?? '',
    'location'      => $activity['location'] ?? '',
    'activity_date' => $activity['activity_date'] ?? '',
    'link'          => $activity['link'] ?? '',
];
$existingImage = $activity['image'] ?? null;
$errors        = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $data = [
        'title'         => Sanitizer::text($_POST['title'] ?? '', 250),
        'activity_type' => (string) ($_POST['activity_type'] ?? 'conference'),
        // Aktiviteler için yalnızca temel biçimlendirme etiketleri
        'description'   => Sanitizer::basicHtml((string) ($_POST['description'] ?? '')),
        'location'      => Sanitizer::text($_POST['location'] ?? '', 160),
        'activity_date' => (string) ($_POST['activity_date'] ?? ''),
        'link'          => trim((string) ($_POST['link'] ?? '')),
    ];

    if (mb_strlen($data['title']) < 3) {
        $errors['title'] = 'Title must be at least 3 characters.';
    }

    // Image
    if (!empty($_POST['remove_image'])) {
        ImageProcessor::delete($existingImage);
        $existingImage = null;
    } elseif (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $result = ImageProcessor::handleUpload($_FILES['image'], 'activity_card', 'activities');
            ImageProcessor::delete($existingImage);
            $existingImage = $result['path'];
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if ($errors === []) {
        $data['image'] = $existingImage;

        if ($activity !== null) {
            $model->update($id, $data);
            Flash::success('Activity updated.');
        } else {
            $id = $model->create($data);
            Flash::success('Activity added.');
        }
        redirect('admin/activity-form.php?id=' . $id);
    }

    Flash::error('Could not save. Please fix the errors.');
}

$preset     = ImageProcessor::PRESETS['activity_card'];
$adminTitle = $activity ? 'Edit Activity' : 'New Activity';

require __DIR__ . '/includes/header.php';
?>

<form class="form admin-form" method="post" enctype="multipart/form-data"
      action="<?= url('admin/activity-form.php' . ($id > 0 ? '?id=' . $id : '')) ?>" data-editor-form>
  <?= App\Csrf::field() ?>

  <div class="admin-form__grid">
    <div class="admin-form__main">
      <section class="panel">
        <div class="form__field">
          <label for="title">Title <span class="req">*</span></label>
          <input type="text" id="title" name="title" required maxlength="250" value="<?= e($data['title']) ?>">
          <?php if (isset($errors['title'])): ?><p class="form__error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>

        <div class="form__field">
          <label for="description">Description</label>
          <textarea id="description" name="description" class="editor-basic" rows="10"><?= e($data['description']) ?></textarea>
          <p class="form__hint">This editor supports only basic tags: paragraph, bold, italic, list, link.</p>
        </div>
      </section>
    </div>

    <aside class="admin-form__side">
      <div class="panel panel--tight">
        <h3 class="panel__title">Details</h3>

        <div class="form__field">
          <label for="activity_type">Type</label>
          <select id="activity_type" name="activity_type">
            <?php foreach (Activity::TYPES as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $data['activity_type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form__field">
          <label for="activity_date">Date</label>
          <input type="date" id="activity_date" name="activity_date" value="<?= e((string) $data['activity_date']) ?>">
        </div>

        <div class="form__field">
          <label for="location">Location</label>
          <input type="text" id="location" name="location" maxlength="160" value="<?= e($data['location']) ?>">
        </div>

        <div class="form__field">
          <label for="link">Link (URL)</label>
          <input type="url" id="link" name="link" maxlength="500" value="<?= e((string) $data['link']) ?>">
        </div>
      </div>

      <div class="panel panel--tight">
        <h3 class="panel__title">Image</h3>

        <?php if (isset($errors['image'])): ?>
          <div class="alert alert--error"><?= e($errors['image']) ?></div>
        <?php endif; ?>

        <?php if ($existingImage): ?>
          <figure class="image-preview">
            <img src="<?= e(upload($existingImage)) ?>" alt="Current image">
          </figure>
          <label class="checkbox">
            <input type="checkbox" name="remove_image" value="1">
            <span>Remove image</span>
          </label>
        <?php endif; ?>

        <div class="form__field">
          <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
          <p class="form__hint">
            Automatically cropped to <strong><?= (int) $preset['w'] ?>×<?= (int) $preset['h'] ?></strong> pixels.
          </p>
        </div>
      </div>

      <div class="admin-form__actions">
        <button class="btn btn--primary btn--block" type="submit">
          <?= $activity ? 'Save changes' : 'Add activity' ?>
        </button>
        <a class="btn btn--ghost btn--block" href="<?= url('admin/activities.php') ?>">Cancel</a>
      </div>
    </aside>
  </div>
</form>

<?php
$editorSelector = 'textarea.editor-basic';
$editorMode     = 'basic';
require __DIR__ . '/includes/tinymce.php';

require __DIR__ . '/includes/footer.php';
?>
