<?php
/**
 * Ayrıştırılmış yayın alanlarını elle düzeltme.
 * (BibTeX ayrıştırıcısının kaçırdığı bir alan varsa buradan tamamlanır.)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\IeeeFormatter;
use App\Model\Publication;
use App\Sanitizer;

$model = new Publication();

$id  = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$pub = $id > 0 ? $model->find($id) : null;

if ($pub === null) {
    Flash::error('Publication not found.');
    redirect('admin/publications.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $data = [
        'type'      => $_POST['type'] ?? $pub['type'],
        'title'     => Sanitizer::text($_POST['title'] ?? '', 500),
        'authors'   => Sanitizer::text($_POST['authors'] ?? '', 900),
        'journal'   => Sanitizer::text($_POST['journal'] ?? '', 300),
        'booktitle' => Sanitizer::text($_POST['booktitle'] ?? '', 300),
        'publisher' => Sanitizer::text($_POST['publisher'] ?? '', 220),
        'address'   => Sanitizer::text($_POST['address'] ?? '', 160),
        'year'      => trim((string) ($_POST['year'] ?? '')),
        'volume'    => Sanitizer::text($_POST['volume'] ?? '', 40),
        'number'    => Sanitizer::text($_POST['number'] ?? '', 40),
        'pages'     => Sanitizer::text($_POST['pages'] ?? '', 60),
        'doi'       => Sanitizer::text($_POST['doi'] ?? '', 190),
        'url'       => Sanitizer::text($_POST['url'] ?? '', 500),
    ];

    if (mb_strlen($data['title']) < 3) {
        Flash::error('Title is required.');
    } else {
        $model->update($id, $data);
        Flash::success('Publication updated.');
        redirect('admin/publication-duzenle.php?id=' . $id);
    }
    $pub = array_merge($pub, $data);
}

$fields = [
    'title'     => ['Title', 'text'],
    'authors'   => ['Authors', 'text'],
    'journal'   => ['Journal', 'text'],
    'booktitle' => ['Conference / Book title', 'text'],
    'publisher' => ['Publisher / Institution', 'text'],
    'address'   => ['Place (city, country)', 'text'],
    'year'      => ['Year', 'number'],
    'volume'    => ['Volume', 'text'],
    'number'    => ['Number', 'text'],
    'pages'     => ['Pages', 'text'],
    'doi'       => ['DOI', 'text'],
    'url'       => ['URL', 'url'],
];

$adminTitle = 'Edit Publication';
require __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <h2 class="panel__title">IEEE Preview</h2>
  <p class="pub__citation"><?= IeeeFormatter::format($pub) ?></p>
</section>

<form class="form" method="post" action="<?= url('admin/publication-duzenle.php?id=' . $id) ?>">
  <?= App\Csrf::field() ?>

  <section class="panel">
    <div class="form__field">
      <label for="type">Type</label>
      <select id="type" name="type">
        <?php foreach (Publication::TYPES as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $pub['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php foreach ($fields as $name => [$label, $inputType]): ?>
      <div class="form__field">
        <label for="<?= e($name) ?>"><?= e($label) ?></label>
        <input type="<?= e($inputType) ?>" id="<?= e($name) ?>" name="<?= e($name) ?>"
               value="<?= e((string) $pub[$name]) ?>">
        <?php if ($name === 'authors'): ?>
          <p class="form__hint">Full names, separated by semicolons: <code>Önder Eyecioğlu; Batuhan Hangün</code>.
             Conversion to IEEE initials is automatic.</p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div class="form__actions">
      <button class="btn btn--primary" type="submit">Save</button>
      <a class="btn btn--ghost" href="<?= url('admin/publications.php') ?>">Cancel</a>
    </div>
  </section>
</form>

<?php if (!empty($pub['raw_bibtex'])): ?>
  <section class="panel">
    <h2 class="panel__title">Source BibTeX</h2>
    <pre class="code-block mono"><?= e($pub['raw_bibtex']) ?></pre>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
