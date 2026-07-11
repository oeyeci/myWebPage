<?php
/**
 * Blog — yayınlanmış yazıların sayfalanmış listesi.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\Post;

const PER_PAGE = 6;

$postModel = new Post();

$page   = max(1, (int) ($_GET['sayfa'] ?? 1));
$total  = $postModel->publishedCount();
$pages  = max(1, (int) ceil($total / PER_PAGE));
$page   = min($page, $pages);
$posts  = $postModel->published(PER_PAGE, ($page - 1) * PER_PAGE);

$pageTitle       = 'Blog';
$pageLede        = 'Academic and technical writing on quantum computing, machine learning and parallel programming.';
$pageDescription = 'Önder Eyecioğlu — technical writing on quantum computing, deep learning and HPC.';

require __DIR__ . '/includes/header.php';
?>

<div class="container">
  <?php if ($posts === []): ?>
    <p class="empty">No published posts yet.</p>
  <?php endif; ?>

  <div class="card-grid card-grid--3">
    <?php foreach ($posts as $post): ?>
      <?php $href = url('blog-detail.php?id=' . (int) $post['id']); ?>
      <article class="card">
        <a class="card__media" href="<?= $href ?>">
          <?php if ($post['featured_image']): ?>
            <img src="<?= e(upload($post['featured_image'])) ?>" alt="" loading="lazy">
          <?php else: ?>
            <span class="card__media-placeholder" aria-hidden="true"></span>
          <?php endif; ?>
        </a>

        <div class="card__body">
          <time class="card__date" datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>">
            <?= e(tr_date($post['published_at'])) ?>
          </time>

          <h2 class="card__title"><a href="<?= $href ?>"><?= e($post['title']) ?></a></h2>

          <p class="card__excerpt"><?= e($post['excerpt'] ?: excerpt($post['content'], 200)) ?></p>

          <a class="card__more" href="<?= $href ?>">Read post &rarr;</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Pagination">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a class="pagination__link<?= $i === $page ? ' is-active' : '' ?>"
           href="<?= url('blog.php?sayfa=' . $i) ?>"
           <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
      <?php endfor; ?>
    </nav>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
