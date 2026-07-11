<?php
/**
 * Blog yazısını düzenle.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/post-helpers.php';

use App\Flash;
use App\Model\Post;

$postModel = new Post();

$id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$post = $id > 0 ? $postModel->find($id) : null;

if ($post === null) {
    Flash::error('Post not found.');
    redirect('admin/blog.php');
}

$errors = [];
$data   = [
    'title'        => $post['title'],
    'slug'         => $post['slug'],
    'excerpt'      => $post['excerpt'],
    'content'      => $post['content'],
    'status'       => $post['status'],
    'published_at' => (string) $post['published_at'],
];
$existingImage = $post['featured_image'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $data   = post_collect();
    $errors = post_validate($data);

    [$imagePath, $imageError] = post_featured_image($existingImage);
    if ($imageError !== null) {
        $errors['featured_image'] = $imageError;
    } else {
        $existingImage = $imagePath;
    }

    if ($errors === []) {
        $data['featured_image'] = $imagePath;
        $postModel->update($id, $data);

        Flash::success('Post updated.');
        redirect('admin/blog-duzenle.php?id=' . $id);
    }

    Flash::error('Changes could not be saved. Please fix the highlighted fields.');
}

$formAction  = url('admin/blog-duzenle.php?id=' . $id);
$submitLabel = 'Save changes';

$adminTitle = 'Edit Post';
$useMathJax = true;

$adminActions = '<a class="btn btn--ghost btn--sm" href="' . url('blog-detail.php?id=' . $id)
    . '" target="_blank" rel="noopener">View on site &nearr;</a>';

require __DIR__ . '/includes/header.php';

if (isset($errors['featured_image'])) {
    echo '<div class="alert alert--error">' . e($errors['featured_image']) . '</div>';
}

require __DIR__ . '/includes/_post_fields.php';
require __DIR__ . '/includes/footer.php';
