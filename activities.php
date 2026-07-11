<?php
/**
 * Aktiviteler — konferanslar, projeler, hakemlikler, davetli konuşmalar,
 * patentler ve tez danışmanlıkları. Her kayıt görsel + açıklama içerir.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\Activity;

$activityModel = new Activity();

$type = $_GET['tur'] ?? '';
$type = isset(Activity::TYPES[$type]) ? $type : null;

$activities = $activityModel->listing($type);
$counts     = $activityModel->countsByType();

$pageTitle       = 'Activities';
$pageLede        = 'Conferences, research projects, editorial and review work, patents and thesis supervision.';
$pageDescription = 'Önder Eyecioğlu — conference roles, TÜBİTAK projects, patents and thesis supervision.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">

  <nav class="filters" aria-label="Filter by activity type">
    <a class="filter<?= $type === null ? ' is-active' : '' ?>" href="<?= url('activities.php') ?>">
      All <span class="filter__count"><?= array_sum($counts) ?></span>
    </a>
    <?php foreach (Activity::TYPES as $key => $label): ?>
      <?php if (empty($counts[$key])) { continue; } ?>
      <a class="filter<?= $type === $key ? ' is-active' : '' ?>"
         href="<?= url('activities.php?tur=' . urlencode($key)) ?>">
        <?= e($label) ?> <span class="filter__count"><?= (int) $counts[$key] ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($activities === []): ?>
    <p class="empty">No activities of this type.</p>
  <?php endif; ?>

  <div class="activity-list">
    <?php foreach ($activities as $activity): ?>
      <article class="activity">
        <div class="activity__media">
          <?php if ($activity['image']): ?>
            <img src="<?= e(upload($activity['image'])) ?>" alt="<?= e($activity['title']) ?>" loading="lazy">
          <?php else: ?>
            <span class="activity__media-placeholder" aria-hidden="true">
              <?= e(mb_substr(Activity::TYPES[$activity['activity_type']], 0, 1)) ?>
            </span>
          <?php endif; ?>
        </div>

        <div class="activity__body">
          <div class="activity__meta">
            <span class="tag tag--<?= e($activity['activity_type']) ?>">
              <?= e(Activity::TYPES[$activity['activity_type']]) ?>
            </span>
            <?php if ($activity['activity_date']): ?>
              <time datetime="<?= e($activity['activity_date']) ?>"><?= e(tr_date($activity['activity_date'], false)) ?></time>
            <?php endif; ?>
            <?php if ($activity['location'] !== ''): ?>
              <span class="activity__location"><?= e($activity['location']) ?></span>
            <?php endif; ?>
          </div>

          <h2 class="activity__title"><?= e($activity['title']) ?></h2>

          <div class="prose prose--compact">
            <?= $activity['description'] /* Sanitizer::basicHtml() ile temizlenmiş */ ?>
          </div>

          <?php if (!empty($activity['link'])): ?>
            <a class="activity__link" href="<?= e($activity['link']) ?>" target="_blank" rel="noopener noreferrer">
              Details &rarr;
            </a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
