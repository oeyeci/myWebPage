<?php
/**
 * Yetenekler — kategoriye göre bar veya etiket olarak görselleştirilir.
 * Bar genişlikleri CSS özel değişkeniyle verilir; JS yalnızca giriş animasyonunu tetikler.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\Skill;

$groups = (new Skill())->grouped();

$pageTitle       = 'Skills';
$pageLede        = 'Programming languages, parallel computing tools and areas of academic expertise.';
$pageDescription = 'Önder Eyecioğlu — programming languages, HPC tools and areas of research expertise.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php if ($groups === []): ?>
    <p class="empty">No skills have been added yet.</p>
  <?php endif; ?>

  <div class="skills-grid">
    <?php foreach ($groups as $group): ?>
      <section class="skill-card">
        <h2 class="skill-card__title"><?= e($group['name']) ?></h2>

        <?php if ($group['display'] === 'tag'): ?>
          <ul class="tag-cloud">
            <?php foreach ($group['skills'] as $skill): ?>
              <li class="tag tag--outline"><?= e($skill['name']) ?></li>
            <?php endforeach; ?>
          </ul>

        <?php else: ?>
          <ul class="skill-bars">
            <?php foreach ($group['skills'] as $skill): ?>
              <li class="skill-bar">
                <div class="skill-bar__head">
                  <span class="skill-bar__name"><?= e($skill['name']) ?></span>
                  <span class="skill-bar__value"><?= (int) $skill['level'] ?>%</span>
                </div>

                <div class="skill-bar__track"
                     role="progressbar"
                     aria-label="<?= e($skill['name']) ?>"
                     aria-valuenow="<?= (int) $skill['level'] ?>"
                     aria-valuemin="0" aria-valuemax="100">
                  <span class="skill-bar__fill" style="--level: <?= (int) $skill['level'] ?>%"></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
