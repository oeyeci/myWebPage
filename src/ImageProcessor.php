<?php
declare(strict_types=1);

namespace App;

use GdImage;
use RuntimeException;

/**
 * PHP GD ile şablona özel görsel yükleme.
 *
 * Şablonda önceden tanımlı her "pozisyon" (sağ üst, sol blok, kapak…) bir
 * PRESET'e karşılık gelir. Yüklenen görsel bu presete göre otomatik olarak
 * yeniden boyutlandırılır ve gerekiyorsa merkezden kırpılır (cover davranışı).
 *
 *   mode = 'crop'  -> tam olarak w×h; taşan kısım merkezden kırpılır
 *   mode = 'fit'   -> en fazla w genişlik; en-boy oranı korunur (h yok sayılır)
 */
final class ImageProcessor
{
    /** Pozisyon anahtarı => hedef boyut ve davranış. */
    public const PRESETS = [
        // About page
        'about_hero'       => ['w' => 440,  'h' => 550, 'mode' => 'crop', 'label' => 'Portrait (vertical, homepage)'],
        'about_right_top'  => ['w' => 420,  'h' => 520, 'mode' => 'crop', 'label' => 'Top right (vertical)'],
        'about_left_block' => ['w' => 520,  'h' => 360, 'mode' => 'crop', 'label' => 'Left block (horizontal)'],
        'about_inline'     => ['w' => 800,  'h' => 0,   'mode' => 'fit',  'label' => 'Inline (free height)'],
        // Blog
        'blog_featured'    => ['w' => 1200, 'h' => 630, 'mode' => 'crop', 'label' => 'Featured image (1200×630)'],
        'blog_inline'      => ['w' => 900,  'h' => 0,   'mode' => 'fit',  'label' => 'In-post image'],
        // Activities
        'activity_card'    => ['w' => 800,  'h' => 500, 'mode' => 'crop', 'label' => 'Activity card (800×500)'],
    ];

    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

    /**
     * $file  : $_FILES['xxx'] dizisi
     * $preset: PRESETS anahtarı
     * $subdir: uploads/ altındaki klasör (about | blog | activities)
     *
     * @return array{path:string,width:int,height:int}  path => "blog/2026/ab12cd.jpg"
     * @throws RuntimeException Geçersiz dosya / işleme hatası
     */
    public static function handleUpload(array $file, string $preset, string $subdir): array
    {
        if (!isset(self::PRESETS[$preset])) {
            throw new RuntimeException("Undefined image position: {$preset}");
        }
        self::assertValidUpload($file);

        $mime = self::detectMime($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Only JPG, PNG, GIF and WEBP images can be uploaded.');
        }

        $targetDir = self::ensureDir($subdir);
        $relDir    = trim($subdir, '/') . '/' . date('Y');

        // GD yoksa uygulama çökmesin: dosya olduğu gibi saklanır.
        if (!extension_loaded('gd')) {
            $ext      = self::ALLOWED_MIME[$mime];
            $filename = self::randomName($ext);
            if (!move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
                throw new RuntimeException('Dosya kaydedilemedi.');
            }
            [$w, $h] = getimagesize($targetDir . '/' . $filename) ?: [0, 0];

            return ['path' => "$relDir/$filename", 'width' => (int) $w, 'height' => (int) $h];
        }

        $source = self::createFromFile($file['tmp_name'], $mime);
        $config = self::PRESETS[$preset];

        $canvas = $config['mode'] === 'crop'
            ? self::cropToFill($source, $config['w'], $config['h'])
            : self::fitToWidth($source, $config['w']);

        imagedestroy($source);

        $hasAlpha = in_array($mime, ['image/png', 'image/webp', 'image/gif'], true);
        $ext      = $hasAlpha ? 'png' : 'jpg';
        $filename = self::randomName($ext);
        $fullPath = $targetDir . '/' . $filename;

        $saved = $hasAlpha
            ? imagepng($canvas, $fullPath, 6)
            : imagejpeg($canvas, $fullPath, 85);

        $width  = imagesx($canvas);
        $height = imagesy($canvas);
        imagedestroy($canvas);

        if (!$saved) {
            throw new RuntimeException('The image could not be written to disk.');
        }
        @chmod($fullPath, 0644);

        return ['path' => "$relDir/$filename", 'width' => $width, 'height' => $height];
    }

    /**
     * Diskteki mevcut bir dosyayı (yüklenmiş $_FILES değil) verilen presete göre
     * işler. Seed/ithalat betiklerinde kullanılır; handleUpload ile aynı GD
     * mantığını uygular.
     *
     * @return array{path:string,width:int,height:int}
     * @throws RuntimeException
     */
    public static function renderPreset(string $srcPath, string $preset, string $subdir): array
    {
        if (!isset(self::PRESETS[$preset])) {
            throw new RuntimeException("Undefined image position: {$preset}");
        }
        if (!is_file($srcPath) || getimagesize($srcPath) === false) {
            throw new RuntimeException("Source is not a valid image: {$srcPath}");
        }
        if (!extension_loaded('gd')) {
            throw new RuntimeException('The GD extension is required for image processing.');
        }

        $mime = self::detectMime($srcPath);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Unsupported image type: ' . $mime);
        }

        $targetDir = self::ensureDir($subdir);
        $relDir    = trim($subdir, '/') . '/' . date('Y');

        $source = self::createFromFile($srcPath, $mime);
        $config = self::PRESETS[$preset];

        $canvas = $config['mode'] === 'crop'
            ? self::cropToFill($source, $config['w'], $config['h'])
            : self::fitToWidth($source, $config['w']);
        imagedestroy($source);

        $hasAlpha = in_array($mime, ['image/png', 'image/webp', 'image/gif'], true);
        $ext      = $hasAlpha ? 'png' : 'jpg';
        $filename = self::randomName($ext);
        $fullPath = $targetDir . '/' . $filename;

        $saved  = $hasAlpha ? imagepng($canvas, $fullPath, 6) : imagejpeg($canvas, $fullPath, 88);
        $width  = imagesx($canvas);
        $height = imagesy($canvas);
        imagedestroy($canvas);

        if (!$saved) {
            throw new RuntimeException('The image could not be written to disk.');
        }
        @chmod($fullPath, 0644);

        return ['path' => "$relDir/$filename", 'width' => $width, 'height' => $height];
    }

    /** Veritabanından silinen görselin dosyasını da temizler. */
    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        // Dizin atlama (path traversal) koruması
        $full = realpath(UPLOAD_PATH . '/' . ltrim($relativePath, '/'));
        $base = realpath(UPLOAD_PATH);

        if ($full && $base && str_starts_with($full, $base) && is_file($full)) {
            @unlink($full);
        }
    }

    public static function presetLabel(string $preset): string
    {
        return self::PRESETS[$preset]['label'] ?? $preset;
    }

    /* ------------------------------------------------------------------ */

    private static function assertValidUpload(array $file): void
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
                UPLOAD_ERR_PARTIAL                        => 'The file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE                        => 'No file was selected.',
                default                                   => 'Upload error (code: ' . $error . ').',
            });
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Invalid upload source.');
        }
        if (($file['size'] ?? 0) > MAX_UPLOAD_BYTES) {
            throw new RuntimeException('The file size exceeds the ' . (MAX_UPLOAD_BYTES / 1048576) . ' MB limit.');
        }
        // Checks the real content, not the extension.
        if (getimagesize($file['tmp_name']) === false) {
            throw new RuntimeException('The file is not a valid image.');
        }
    }

    private static function detectMime(string $path): string
    {
        $info = getimagesize($path);
        return is_array($info) && isset($info['mime']) ? strtolower($info['mime']) : '';
    }

    private static function createFromFile(string $path, string $mime): GdImage
    {
        $image = match ($mime) {
            'image/jpeg', 'image/pjpeg' => imagecreatefromjpeg($path),
            'image/png'                 => imagecreatefrompng($path),
            'image/gif'                 => imagecreatefromgif($path),
            'image/webp'                => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
            default                     => false,
        };
        if (!$image instanceof GdImage) {
            throw new RuntimeException('The image could not be read.');
        }
        return $image;
    }

    /** Hedef kutuyu tamamen dolduracak şekilde ölçekleyip merkezden kırpar. */
    private static function cropToFill(GdImage $src, int $targetW, int $targetH): GdImage
    {
        $srcW = imagesx($src);
        $srcH = imagesy($src);

        $scale = max($targetW / $srcW, $targetH / $srcH);
        $cropW = (int) round($targetW / $scale);
        $cropH = (int) round($targetH / $scale);
        $srcX  = (int) round(($srcW - $cropW) / 2);
        $srcY  = (int) round(($srcH - $cropH) / 2);

        $dst = self::blankCanvas($targetW, $targetH);
        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

        return $dst;
    }

    /** Genişliği sabitler, yüksekliği orantılı hesaplar. Küçük görselleri büyütmez. */
    private static function fitToWidth(GdImage $src, int $maxW): GdImage
    {
        $srcW = imagesx($src);
        $srcH = imagesy($src);

        if ($srcW <= $maxW) {
            $maxW = $srcW;
        }
        $newH = (int) max(1, round($srcH * ($maxW / $srcW)));

        $dst = self::blankCanvas($maxW, $newH);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxW, $newH, $srcW, $srcH);

        return $dst;
    }

    /** Saydamlığı koruyan boş tuval. */
    private static function blankCanvas(int $w, int $h): GdImage
    {
        $canvas = imagecreatetruecolor($w, $h);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
        imagefilledrectangle($canvas, 0, 0, $w, $h, $transparent);
        imagealphablending($canvas, true);

        return $canvas;
    }

    private static function randomName(string $ext): string
    {
        return date('md') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    }

    private static function ensureDir(string $subdir): string
    {
        $dir = UPLOAD_PATH . '/' . trim($subdir, '/') . '/' . date('Y');
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('The upload folder could not be created.');
        }
        return $dir;
    }
}
