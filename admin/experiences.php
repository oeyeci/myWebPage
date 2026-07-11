<?php
/**
 * Deneyimler — liste + ekle/düzenle formu aynı sayfada.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\Model\Experience;
use App\Sanitizer;

$model = new Experience();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $model->delete((int) ($_POST['id'] ?? 0));
        Flash::success('Record deleted.');
        redirect('admin/experiences.php');
    }

    $data = [
        'category'     => (string) ($_POST['category'] ?? 'academic'),
        'title'        => Sanitizer::text($_POST['title'] ?? '', 180),
        'organization' => Sanitizer::text($_POST['organization'] ?? '', 220),
        'location'     => Sanitizer::text($_POST['location'] ?? '', 120),
        'start_date'   => (string) ($_POST['start_date'] ?? ''),
        'end_date'     => (string) ($_POST['end_date'] ?? ''),
        'is_current'   => !empty($_POST['is_current']),
        'description'  => Sanitizer::text($_POST['description'] ?? '', 1000),
    ];

    if ($data['title'] === '' || $data['organization'] === '') {
        Flash::error('Title and organization fields are required.');
    } elseif ($action === 'update') {
        $model->update((int) ($_POST['id'] ?? 0), $data);
        Flash::success('Record updated.');
        redirect('admin/experiences.php');
    } else {
        $model->create($data);
        Flash::success('Record added.');
        redirect('admin/experiences.php');
    }
}

$editId  = (int) ($_GET['edit'] ?? 0);
$editing = $editId > 0 ? $model->find($editId) : null;

$grouped = $model->grouped();

$adminTitle = 'Experience';
require __DIR__ . '/includes/header.php';
?>

<div class="two-col two-col--sticky">
  <div>
    <?php foreach ($grouped as $category => $items): ?>
      <section class="panel">
        <h2 class="panel__title"><?= e(Experience::CATEGORIES[$category]) ?></h2>

        <table class="table">
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td>
                  <strong><?= e($item['title']) ?></strong><br>
                  <span class="muted"><?= e($item['organization']) ?></span>
                </td>
                <td class="muted" style="white-space:nowrap">
                  <?= e(date_range($item['start_date'], $item['end_date'], (bool) $item['is_current'])) ?>
                </td>
                <td class="table__actions">
                  <a class="btn btn--ghost btn--sm" href="<?= url('admin/experiences.php?edit=' . (int) $item['id']) ?>#form">Edit</a>
                  <form method="post" action="<?= url('admin/experiences.php') ?>" data-confirm="Delete this record?">
                    <?= App\Csrf::field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endforeach; ?>

    <?php if ($grouped === []): ?>
      <p class="empty">No experience records yet.</p>
    <?php endif; ?>
  </div>

  <aside id="form">
    <section class="panel">
      <h2 class="panel__title"><?= $editing ? 'Edit Record' : 'New Record' ?></h2>

      <form class="form" method="post" action="<?= url('admin/experiences.php') ?>">
        <?= App\Csrf::field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
        <?php if ($editing): ?>
          <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
        <?php endif; ?>

        <div class="form__field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <?php foreach (Experience::CATEGORIES as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= ($editing['category'] ?? '') === $key ? 'selected' : '' ?>>
                <?= e($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form__field">
          <label for="title">Title / Position <span class="req">*</span></label>
          <input type="text" id="title" name="title" required maxlength="180" value="<?= e($editing['title'] ?? '') ?>">
        </div>

        <div class="form__field">
          <label for="organization">Organization <span class="req">*</span></label>
          <input type="text" id="organization" name="organization" required maxlength="220"
                 value="<?= e($editing['organization'] ?? '') ?>">
        </div>

        <div class="form__field">
          <label for="location">Location</label>
          <input type="text" id="location" name="location" maxlength="120" value="<?= e($editing['location'] ?? '') ?>">
        </div>

        <div class="form__row">
          <div class="form__field">
            <label for="start_date">Start</label>
            <input type="date" id="start_date" name="start_date" value="<?= e($editing['start_date'] ?? '') ?>">
          </div>
          <div class="form__field">
            <label for="end_date">End</label>
            <input type="date" id="end_date" name="end_date" value="<?= e($editing['end_date'] ?? '') ?>">
          </div>
        </div>

        <label class="checkbox">
          <input type="checkbox" name="is_current" value="1" <?= !empty($editing['is_current']) ? 'checked' : '' ?>>
          <span>Currently ongoing</span>
        </label>

        <div class="form__field">
          <label for="description">Description</label>
          <textarea id="description" name="description" rows="3" maxlength="1000"><?= e($editing['description'] ?? '') ?></textarea>
        </div>

        <div class="form__actions">
          <button class="btn btn--primary" type="submit"><?= $editing ? 'Update' : 'Add' ?></button>
          <?php if ($editing): ?>
            <a class="btn btn--ghost" href="<?= url('admin/experiences.php') ?>">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </section>
  </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
