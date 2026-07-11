<?php
/**
 * Yayınlar — BibTeX'ten ayrıştırılmış kayıtlar, IEEE biçiminde ve
 * yıla göre azalan sırada listelenir.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\IeeeFormatter;
use App\Model\Publication;

$publication = new Publication();

$type = $_GET['type'] ?? '';
$type = isset(Publication::TYPES[$type]) ? $type : null;

$byYear = $publication->groupedByYear($type);
$counts = $publication->countsByType();
$total  = array_sum($counts);

$pageTitle       = 'Publications';
$pageLede        = 'Journal articles, conference papers and book chapters — in IEEE citation style.';
$pageDescription = 'Assoc. Prof. Önder Eyecioğlu — peer-reviewed journal articles and international conference papers.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">

  <nav class="filters" aria-label="Filter by publication type">
    <a class="filter<?= $type === null ? ' is-active' : '' ?>" href="<?= url('publications.php') ?>">
      All <span class="filter__count"><?= (int) $total ?></span>
    </a>
    <?php foreach (Publication::TYPES as $key => $label): ?>
      <?php if (empty($counts[$key])) { continue; } ?>
      <a class="filter<?= $type === $key ? ' is-active' : '' ?>"
         href="<?= url('publications.php?type=' . urlencode($key)) ?>">
        <?= e($label) ?> <span class="filter__count"><?= (int) $counts[$key] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($byYear === []): ?>
    <p class="empty">No publications of this type yet.</p>
  <?php endif; ?>

  <?php $index = 0; ?>
  <?php foreach ($byYear as $year => $items): ?>
    <section class="section pub-year">
      <h2 class="pub-year__heading">
        <span><?= $year > 0 ? (int) $year : 'Undated' ?></span>
        <span class="pub-year__count"><?= count($items) ?> publication<?= count($items) === 1 ? '' : 's' ?></span>
      </h2>

      <ol class="pub-list">
        <?php foreach ($items as $pub): ?>
          <?php $index++; ?>
          <li class="pub" id="pub-<?= (int) $pub['id'] ?>">
            <span class="pub__index">[<?= $index ?>]</span>

            <div class="pub__body">
              <p class="pub__citation"><?= IeeeFormatter::format($pub) ?></p>

              <div class="pub__meta">
                <span class="tag tag--<?= e($pub['type']) ?>"><?= e(Publication::TYPES[$pub['type']] ?? $pub['type']) ?></span>

                <button class="pub__copy" type="button"
                        data-citation="<?= e(IeeeFormatter::plain($pub)) ?>">
                  Copy citation
                </button>

                <?php if ($pub['doi'] !== ''): ?>
                  <a class="pub__link" href="https://doi.org/<?= e(rawurlencode($pub['doi'])) ?>"
                     target="_blank" rel="noopener noreferrer">DOI</a>
                <?php endif; ?>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
