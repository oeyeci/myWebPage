<?php
/**
 * Yeni blog yazısı.
 *
 * Akış:  POST → CSRF (includes/auth.php) → temizle → doğrula → kapak görselini işle
 *        → kaydet → yönlendir.
 *
 * İçerik alanı TinyMCE ile düzenlenir; hem ham HTML hem LaTeX ($…$ / $$…$$)
 * kabul eder. Sunucu tarafında Sanitizer::richHtml() yalnızca script etiketlerini,
 * olay yakalayıcı özniteliklerini ve tehlikeli URL şemalarını ayıklar — matematik
 * ifadelerine dokunmaz.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/post-helpers.php';

use App\Flash;
use App\Model\Post;

$errors = [];
$data   = [
    'title'        => '',
    'slug'         => '',
    'excerpt'      => '',
    'content'      => '',
    'status'       => 'draft',
    'published_at' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $data   = post_collect();
    $errors = post_validate($data);

    [$imagePath, $imageError] = post_featured_image(null);
    if ($imageError !== null) {
        $errors['featured_image'] = $imageError;
    }

    if ($errors === []) {
        $data['featured_image'] = $imagePath;

        $postId = (new Post())->create($data);

        Flash::success('Post saved.');
        redirect('admin/blog-duzenle.php?id=' . $postId);
    }

    Flash::error('The form could not be submitted. Please fix the highlighted fields.');
}

$formAction    = url('admin/blog-ekle.php');
$submitLabel   = 'Save post';
$existingImage = null;

$adminTitle = 'New Blog Post';
$useMathJax = true;   // önizleme panelinde formülleri dizmek için

require __DIR__ . '/includes/header.php';

if (isset($errors['featured_image'])) {
    echo '<div class="alert alert--error">' . e($errors['featured_image']) . '</div>';
}

require __DIR__ . '/includes/_post_fields.php';
require __DIR__ . '/includes/footer.php';
