<?php
/**
 * Aktivite listesi.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\ImageProcessor;
use App\Model\Activity;

$model = new Activity();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id  = (int) ($_POST['id'] ?? 0);
    $row = $model->find($id);

    if ($row !== null) {
        ImageProcessor::delete($row['image']);
        $model->delete($id);
        Flash::success('Activity deleted.');
    }
    redirect('admin/activities.php');
}

$type = $_GET['tur'] ?? '';
$type = isset(Activity::TYPES[$type]) ? $type : null;

$items  = $model->listing($type);
$counts = $model->countsByType();

$adminTitle   = 'Activities';
$adminActions = '<a class="btn btn--primary btn--sm" href="' . url('admin/activity-form.php') . '">New activity</a>';

require __DIR__ . '/includes/header.php';
?>

<nav class="filters">
  <a class="filter<?= $type === null ? ' is-active' : '' ?>" href="<?= url('admin/activities.php') ?>">
    All <span class="filter__count"><?= array_sum($counts) ?></span>
  </a>
  <?php foreach (Activity::TYPES as $key => $label): ?>
    <?php if (empty($counts[$key])) { continue; } ?>
    <a class="filter<?= $type === $key ? ' is-active' : '' ?>" href="<?= url('admin/activities.php?tur=' . urlencode($key)) ?>">
      <?= e($label) ?> <span class="filter__count"><?= (int) $counts[$key] ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<section class="panel">
  <?php if ($items === []): ?>
    <p class="empty">No activities. <a href="<?= url('admin/activity-form.php') ?>">Add one.</a></p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th style="width:90px"></th><th>Title</th><th>Type</th><th>Date</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td>
              <?php if ($item['image']): ?>
                <img class="thumb" src="<?= e(upload($item['image'])) ?>" alt="">
              <?php else: ?>
                <span class="thumb thumb--empty" aria-hidden="true"></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="<?= url('admin/activity-form.php?id=' . (int) $item['id']) ?>">
                <strong><?= e($item['title']) ?></strong>
              </a>
              <?php if ($item['location'] !== ''): ?>
                <br><span class="muted"><?= e($item['location']) ?></span>
              <?php endif; ?>
            </td>
            <td><span class="tag tag--<?= e($item['activity_type']) ?>"><?= e(Activity::TYPES[$item['activity_type']]) ?></span></td>
            <td class="muted"><?= e(tr_date($item['activity_date'], false)) ?></td>
            <td class="table__actions">
              <a class="btn btn--ghost btn--sm" href="<?= url('admin/activity-form.php?id=' . (int) $item['id']) ?>">Edit</a>

              <form method="post" action="<?= url('admin/activities.php') ?>" data-confirm="Delete this activity?">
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
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
