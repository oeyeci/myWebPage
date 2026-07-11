<?php
/**
 * BibTeX'ten yayın ekleme.
 *
 * Kullanıcı ham BibTeX metnini (birden çok kayıt olabilir) metin alanına yapıştırır.
 * src/BibTeXParser.php girdiyi title / author / journal / year / volume / number /
 * pages / doi bileşenlerine ayırır ve `publications` tablosuna yazar.
 *
 * "Önizle" düğmesi kayıtları ayrıştırıp IEEE çıktısını gösterir; veritabanına yazmaz.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\BibTeXParser;
use App\Flash;
use App\IeeeFormatter;
use App\Model\Publication;

$raw      = '';
$preview  = [];
$warnings = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $raw    = (string) ($_POST['bibtex'] ?? '');
    $action = $_POST['action'] ?? 'preview';

    if (trim($raw) === '') {
        Flash::error('The BibTeX field is empty.');
    } elseif ($action === 'import') {
        $result = (new Publication())->importBibtex($raw);

        if ($result['inserted'] > 0) {
            Flash::success($result['inserted'] . ' publication(s) imported.'
                . ($result['skipped'] > 0 ? ' ' . $result['skipped'] . ' record(s) skipped.' : ''));
            redirect('admin/publications.php');
        }

        Flash::error('No records could be added.');
        $warnings = $result['warnings'];
    } else {
        $parser   = new BibTeXParser();
        $preview  = $parser->parse($raw);
        $warnings = $parser->warnings();

        if ($preview === []) {
            Flash::error('No valid BibTeX entry found.');
        } else {
            Flash::info(count($preview) . ' record(s) parsed. Review the IEEE output below and import.');
        }
    }
}

$example = <<<'BIB'
@article{eyecioglu2019bxcom,
  title   = {{BXCOM}: a software for computation of radiation sensing},
  author  = {Eyecio{\u{g}}lu, {\"O}nder and El-Khayatt, A. M. and Karabul, Ya{\c{s}}ar},
  journal = {Radiation Effects and Defects in Solids},
  volume  = {174},
  pages   = {1--13},
  year    = {2019},
  doi     = {10.1080/10420150.2019.1596111}
}
BIB;

$adminTitle = 'Add Publication from BibTeX';
require __DIR__ . '/includes/header.php';
?>

<div class="two-col">
  <section class="panel">
    <h2 class="panel__title">BibTeX Input</h2>

    <form class="form" method="post" action="<?= url('admin/publication-ekle.php') ?>">
      <?= App\Csrf::field() ?>

      <div class="form__field">
        <label for="bibtex">Raw BibTeX <span class="req">*</span></label>
        <textarea id="bibtex" name="bibtex" rows="18" class="mono"
                  placeholder="<?= e($example) ?>" required><?= e($raw) ?></textarea>
        <p class="form__hint">
          You can paste multiple entries. LaTeX accents
          (<code>{\u{g}}</code>, <code>{\"o}</code>, <code>{\c{s}}</code>) are automatically
          converted to Unicode characters. The same <code>bibtex_key</code> is not added twice.
        </p>
      </div>

      <div class="form__actions">
        <button class="btn btn--ghost" type="submit" name="action" value="preview">Preview</button>
        <button class="btn btn--primary" type="submit" name="action" value="import">Import</button>
      </div>
    </form>
  </section>

  <section class="panel">
    <h2 class="panel__title">Preview (IEEE)</h2>

    <?php if ($warnings !== []): ?>
      <div class="alert alert--info">
        <strong>Warnings</strong>
        <ul class="tight-list">
          <?php foreach ($warnings as $warning): ?>
            <li><?= e($warning) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if ($preview === []): ?>
      <p class="empty">Paste BibTeX in the field on the left and click <strong>Preview</strong>.</p>
    <?php else: ?>
      <ol class="pub-list">
        <?php foreach ($preview as $entry): ?>
          <li class="pub">
            <div class="pub__body">
              <p class="pub__citation"><?= IeeeFormatter::format($entry) ?></p>
              <div class="pub__meta">
                <span class="tag tag--<?= e($entry['type']) ?>">
                  <?= e(Publication::TYPES[$entry['type']] ?? $entry['type']) ?>
                </span>
                <span class="muted mono"><?= e($entry['bibtex_key']) ?></span>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
