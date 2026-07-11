<?php
/**
 * Deneyimler — kategori bazlı kronolojik zaman tüneli.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\Experience;

$experience = new Experience();
$grouped    = $experience->grouped();

$pageTitle       = 'Experience';
$pageLede        = 'Academic positions, administrative duties, industry experience and academic service.';
$pageDescription = 'Assoc. Prof. Önder Eyecioğlu — academic positions, administrative duties and professional experience.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php if ($grouped === []): ?>
    <p class="empty">No experience records have been added yet.</p>
  <?php endif; ?>

  <?php foreach ($grouped as $category => $items): ?>
    <section class="section">
      <h2 class="section__title"><?= e(Experience::CATEGORIES[$category]) ?></h2>

      <ol class="timeline">
        <?php foreach ($items as $item): ?>
          <li class="timeline__item<?= $item['is_current'] ? ' is-current' : '' ?>">
            <div class="timeline__marker" aria-hidden="true"></div>

            <div class="timeline__content">
              <div class="timeline__period">
                <?= e(date_range($item['start_date'], $item['end_date'], (bool) $item['is_current'])) ?>
                <?php if ($item['is_current']): ?>
                  <span class="badge badge--live">Current</span>
                <?php endif; ?>
              </div>

              <h3 class="timeline__title"><?= e($item['title']) ?></h3>
              <p class="timeline__org"><?= e($item['organization']) ?></p>

              <?php if ($item['location'] !== ''): ?>
                <p class="timeline__location"><?= e($item['location']) ?></p>
              <?php endif; ?>

              <?php if (!empty($item['description'])): ?>
                <p class="timeline__desc"><?= e($item['description']) ?></p>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
