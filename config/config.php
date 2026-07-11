<?php
/**
 * Uygulama yapılandırması.
 * Canlı sunucuya taşırken yalnızca "Veritabanı" ve APP_ENV bloklarını düzenleyin.
 */
declare(strict_types=1);

/* ------------------------------------------------------------------
 | Ortam & gizli bilgiler / Environment & secrets
 |
 | Kimlik bilgileri burada sabit yazılmaz; böylece asla Git'e girmez.
 | Credentials are NOT hardcoded here, so they never land in Git.
 |
 | Çözümleme sırası (ilk bulunan kazanır) / Resolution order (first wins):
 |   1. config/local.php   (git-ignored; production'da / on production use this)
 |   2. ortam değişkenleri / environment variables
 |        (APP_ENV, DB_HOST, DB_NAME, DB_USER, DB_PASS, DB_CHARSET)
 |   3. aşağıdaki yerel XAMPP varsayılanları / local XAMPP defaults below
 |
 | Şablon için bkz. / See template: config/local.php.example
 * ----------------------------------------------------------------- */
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    require $localConfig;
}

defined('APP_ENV')    || define('APP_ENV', getenv('APP_ENV') ?: 'development');
defined('DB_HOST')    || define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
defined('DB_NAME')    || define('DB_NAME', getenv('DB_NAME') ?: 'oeyecioglu');
defined('DB_USER')    || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS')    || define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');
defined('DB_CHARSET') || define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

/* ------------------------------------------------------------------
 | Dosya yolları
 * ----------------------------------------------------------------- */
define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('MAX_UPLOAD_BYTES', 8 * 1024 * 1024); // 8 MB

/* ------------------------------------------------------------------
 | BASE_URL otomatik tespiti (alt dizinde de kök dizinde de çalışır)
 * ----------------------------------------------------------------- */
$docRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
$rootFs  = str_replace('\\', '/', ROOT_PATH);
$base    = ($docRoot !== '' && str_starts_with($rootFs, $docRoot))
    ? substr($rootFs, strlen($docRoot))
    : '';
define('BASE_URL', rtrim($base, '/'));
define('ASSET_URL', BASE_URL . '/assets');
define('UPLOAD_URL', BASE_URL . '/uploads');

/* ------------------------------------------------------------------
 | Hata raporlama
 * ----------------------------------------------------------------- */
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Istanbul');

/* ------------------------------------------------------------------
 | Güvenli oturum
 * ----------------------------------------------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'domain'   => '',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('OEYSESSID');
    session_start();
}

/* ------------------------------------------------------------------
 | PSR-4 benzeri otomatik sınıf yükleyici:  App\Foo\Bar -> src/Foo/Bar.php
 * ----------------------------------------------------------------- */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file     = SRC_PATH . '/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once ROOT_PATH . '/includes/helpers.php';
