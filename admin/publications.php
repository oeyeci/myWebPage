<?php
/**
 * Yayın listesi — düzenleme ve silme.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\IeeeFormatter;
use App\Model\Publication;

$publication = new Publication();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id  = (int) ($_POST['id'] ?? 0);
    $row = $publication->find($id);

    if ($row !== null) {
        $publication->delete($id);
        Flash::success('Publication deleted.');
    } else {
        Flash::error('Publication not found.');
    }
    redirect('admin/publications.php');
}

$type = $_GET['type'] ?? '';
$type = isset(Publication::TYPES[$type]) ? $type : null;

$items  = $publication->listing($type);
$counts = $publication->countsByType();

$adminTitle   = 'Publications';
$adminActions = '<a class="btn btn--primary btn--sm" href="' . url('admin/publication-ekle.php') . '">Add from BibTeX</a>';

require __DIR__ . '/includes/header.php';
?>

<nav class="filters">
  <a class="filter<?= $type === null ? ' is-active' : '' ?>" href="<?= url('admin/publications.php') ?>">
    All <span class="filter__count"><?= array_sum($counts) ?></span>
  </a>
  <?php foreach (Publication::TYPES as $key => $label): ?>
    <?php if (empty($counts[$key])) { continue; } ?>
    <a class="filter<?= $type === $key ? ' is-active' : '' ?>"
       href="<?= url('admin/publications.php?type=' . urlencode($key)) ?>">
      <?= e($label) ?> <span class="filter__count"><?= (int) $counts[$key] ?></span>
    </a>
  <?php endforeach; ?>
</nav>

<section class="panel">
  <?php if ($items === []): ?>
    <p class="empty">No publications. <a href="<?= url('admin/publication-ekle.php') ?>">Add one by pasting BibTeX.</a></p>
  <?php else: ?>
    <ol class="pub-list">
      <?php foreach ($items as $pub): ?>
        <li class="pub">
          <span class="pub__index"><?= (int) $pub['year'] ?></span>

          <div class="pub__body">
            <p class="pub__citation"><?= IeeeFormatter::format($pub) ?></p>

            <div class="pub__meta">
              <span class="tag tag--<?= e($pub['type']) ?>"><?= e(Publication::TYPES[$pub['type']] ?? $pub['type']) ?></span>
              <span class="muted mono"><?= e($pub['bibtex_key']) ?></span>

              <a class="btn btn--ghost btn--sm" href="<?= url('admin/publication-duzenle.php?id=' . (int) $pub['id']) ?>">Edit</a>

              <form method="post" action="<?= url('admin/publications.php') ?>"
                    data-confirm="Permanently delete this publication?">
                <?= App\Csrf::field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $pub['id'] ?>">
                <button class="btn btn--danger btn--sm" type="submit">Delete</button>
              </form>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
