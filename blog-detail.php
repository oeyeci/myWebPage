<?php
/**
 * Blog detay — HTML + LaTeX içeriğin render edildiği sayfa.
 *
 * İçerik yönetici panelinde TinyMCE ile yazılır, Sanitizer::richHtml() ile
 * temizlenir ve burada olduğu gibi basılır. $…$ ve $$…$$ arasındaki matematik
 * ifadelerini istemci tarafında MathJax işler ($useMathJax = true).
 */
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

use App\Model\Post;

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('blog.php');
}

$postModel = new Post();
$post      = $postModel->findPublished($id);

if ($post === null) {
    http_response_code(404);
    $pageTitle = 'Post not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container"><p class="empty">The post you are looking for may have been unpublished or never existed. '
       . '<a href="' . url('blog.php') . '">Back to the blog</a>.</p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$postModel->incrementViews($id);
$neighbours = $postModel->neighbours($post);

$pageTitle       = $post['title'];
$pageDescription = $post['excerpt'] ?: excerpt($post['content']);
$hideHeaderBlock = true;
$useMathJax      = true;   // <-- LaTeX render'ı yalnızca bu sayfada yüklenir
$bodyClass       = 'page-post';

require __DIR__ . '/includes/header.php';
?>

<article class="post">
  <header class="post__head">
    <div class="container container--narrow">
      <a class="post__back" href="<?= url('blog.php') ?>">&larr; Blog</a>

      <h1 class="post__title"><?= e($post['title']) ?></h1>

      <div class="post__meta">
        <time datetime="<?= e(substr((string) $post['published_at'], 0, 10)) ?>">
          <?= e(tr_date($post['published_at'])) ?>
        </time>
        <span aria-hidden="true">·</span>
        <span><?= (int) $post['views'] + 1 ?> views</span>
      </div>
    </div>
  </header>

  <?php if ($post['featured_image']): ?>
    <figure class="post__cover">
      <div class="container container--narrow">
        <img src="<?= e(upload($post['featured_image'])) ?>" alt="<?= e($post['title']) ?>">
      </div>
    </figure>
  <?php endif; ?>

  <div class="container container--narrow">
    <div class="prose prose--post">
      <?= $post['content'] /* Yönetici içeriği: Sanitizer::richHtml() ile kaydedildi */ ?>
    </div>

    <nav class="post-nav" aria-label="Diğer yazılar">
      <?php if ($neighbours['prev']): ?>
        <a class="post-nav__link post-nav__link--prev"
           href="<?= url('blog-detail.php?id=' . (int) $neighbours['prev']['id']) ?>">
          <span class="post-nav__dir">&larr; Previous post</span>
          <span class="post-nav__title"><?= e($neighbours['prev']['title']) ?></span>
        </a>
      <?php else: ?>
        <span></span>
      <?php endif; ?>

      <?php if ($neighbours['next']): ?>
        <a class="post-nav__link post-nav__link--next"
           href="<?= url('blog-detail.php?id=' . (int) $neighbours['next']['id']) ?>">
          <span class="post-nav__dir">Next post &rarr;</span>
          <span class="post-nav__title"><?= e($neighbours['next']['title']) ?></span>
        </a>
      <?php endif; ?>
    </nav>
  </div>
</article>

<?php require __DIR__ . '/includes/footer.php'; ?>
