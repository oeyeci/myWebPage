<?php
/**
 * Blog yazıları listesi.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

use App\Flash;
use App\ImageProcessor;
use App\Model\Post;

$postModel = new Post();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id   = (int) ($_POST['id'] ?? 0);
    $post = $postModel->find($id);

    if ($post !== null) {
        ImageProcessor::delete($post['featured_image']);
        $postModel->delete($id);
        Flash::success('“' . $post['title'] . '” deleted.');
    } else {
        Flash::error('Post not found.');
    }
    redirect('admin/blog.php');
}

$posts = $postModel->all('published_at', 'DESC');

$adminTitle   = 'Blog';
$adminActions = '<a class="btn btn--primary btn--sm" href="' . url('admin/blog-ekle.php') . '">New post</a>';

require __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <?php if ($posts === []): ?>
    <p class="empty">No posts yet. <a href="<?= url('admin/blog-ekle.php') ?>">Write your first one.</a></p>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr>
          <th style="width:70px"></th>
          <th>Title</th>
          <th>Status</th>
          <th>Published</th>
          <th>Views</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($posts as $post): ?>
          <tr>
            <td>
              <?php if ($post['featured_image']): ?>
                <img class="thumb" src="<?= e(upload($post['featured_image'])) ?>" alt="">
              <?php else: ?>
                <span class="thumb thumb--empty" aria-hidden="true"></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="<?= url('admin/blog-duzenle.php?id=' . (int) $post['id']) ?>">
                <strong><?= e($post['title']) ?></strong>
              </a>
              <br><span class="muted">/<?= e($post['slug']) ?></span>
            </td>
            <td>
              <span class="pill pill--<?= $post['status'] === 'published' ? 'live' : 'draft' ?>">
                <?= $post['status'] === 'published' ? 'Published' : 'Draft' ?>
              </span>
            </td>
            <td class="muted"><?= e(tr_date($post['published_at'])) ?></td>
            <td class="muted"><?= (int) $post['views'] ?></td>
            <td class="table__actions">
              <a class="btn btn--ghost btn--sm" href="<?= url('admin/blog-duzenle.php?id=' . (int) $post['id']) ?>">Edit</a>

              <form method="post" action="<?= url('admin/blog.php') ?>"
                    data-confirm="Permanently delete “<?= e($post['title']) ?>”?">
                <?= App\Csrf::field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $post['id'] ?>">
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
