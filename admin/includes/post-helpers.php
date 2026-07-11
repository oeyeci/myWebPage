<?php
/**
 * blog-ekle.php ve blog-duzenle.php arasında paylaşılan form mantığı.
 */
declare(strict_types=1);

use App\ImageProcessor;
use App\Sanitizer;

/** Formdan gelen ham girdiyi temizleyip normalize eder. */
function post_collect(): array
{
    return [
        'title'        => Sanitizer::text($_POST['title'] ?? '', 250),
        'slug'         => Sanitizer::text($_POST['slug'] ?? '', 250),
        'excerpt'      => Sanitizer::text($_POST['excerpt'] ?? '', 500),
        // Blog gövdesi: ham HTML + LaTeX korunur, yalnızca script/olay yakalayıcı temizlenir
        'content'      => Sanitizer::richHtml((string) ($_POST['content'] ?? '')),
        'status'       => ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft',
        'published_at' => trim((string) ($_POST['published_at'] ?? '')),
    ];
}

/** @return array<string,string> alan adı => hata mesajı */
function post_validate(array $data): array
{
    $errors = [];

    if (mb_strlen($data['title']) < 3) {
        $errors['title'] = 'Title must be at least 3 characters.';
    }
    if (trim(strip_tags($data['content'])) === '') {
        $errors['content'] = 'Post content cannot be empty.';
    }
    if ($data['published_at'] !== '' && strtotime(str_replace('T', ' ', $data['published_at'])) === false) {
        $errors['published_at'] = 'The publish date is invalid.';
    }

    return $errors;
}

/**
 * Kapak görselini işler.
 *
 * @param string|null $existing Düzenlemede mevcut görselin yolu
 * @return array{0: ?string, 1: ?string}  [yeniYol, hataMesajı]
 */
function post_featured_image(?string $existing = null): array
{
    // "Görseli kaldır" işaretlendiyse
    if (!empty($_POST['remove_image'])) {
        ImageProcessor::delete($existing);
        return [null, null];
    }

    $file = $_FILES['featured_image'] ?? null;

    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [$existing, null]; // dokunma
    }

    try {
        $result = ImageProcessor::handleUpload($file, 'blog_featured', 'blog');
        ImageProcessor::delete($existing); // eskisini temizle

        return [$result['path'], null];
    } catch (RuntimeException $e) {
        return [$existing, $e->getMessage()];
    }
}

/** datetime-local girdisi için değeri biçimlendirir. */
function datetime_local(?string $value): string
{
    if (!$value) {
        return date('Y-m-d\TH:i');
    }
    $ts = strtotime($value);

    return $ts !== false ? date('Y-m-d\TH:i', $ts) : date('Y-m-d\TH:i');
}
