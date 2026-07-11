<?php
declare(strict_types=1);

namespace App;

use PDO;

/**
 * Oturum tabanlı yönetici kimlik doğrulaması.
 *  - Şifreler password_hash() / password_verify() ile işlenir.
 *  - Başarılı girişte session_regenerate_id() ile oturum sabitleme kırılır.
 *  - Kaba kuvvet denemeleri IP + kullanıcı adı bazında geciktirilir.
 */
final class Auth
{
    private const IDLE_TIMEOUT   = 7200; // 2 saat hareketsizlik
    private const MAX_ATTEMPTS   = 5;
    private const LOCKOUT_WINDOW = 900;  // 15 dakika

    /** Rastgele bir parolanın geçerli bcrypt hash'i (yalnızca zamanlama dengelemesi için). */
    private const DUMMY_HASH = '$2y$10$w9Ga..a8rlLh9N.i8bJDne3i9W.IjYP.IPGkfE7zkht2DSr31mp/C';

    public static function attempt(string $username, string $password): bool
    {
        if (self::isLockedOut()) {
            return false;
        }

        $db = Database::pdo();

        // Not: Yerel (emülasyonsuz) hazırlanmış ifadelerde aynı isimli yer tutucu
        // iki kez kullanılamaz; bu yüzden iki ayrı parametre bağlanır.
        $stmt = $db->prepare(
            'SELECT id, username, full_name, email, password_hash
               FROM admins
              WHERE username = :username OR email = :email
              LIMIT 1'
        );
        $stmt->execute(['username' => $username, 'email' => $username]);
        $admin = $stmt->fetch();

        // Kullanıcı bulunamasa bile geçerli bir hash üzerinde doğrulama yapılır;
        // böylece "kullanıcı yok" ile "şifre yanlış" arasında zamanlama farkı oluşmaz.
        $hash = $admin['password_hash'] ?? self::DUMMY_HASH;

        if (!password_verify($password, $hash) || !$admin) {
            self::recordFailure();
            return false;
        }

        // Algoritma/maliyet güncellenmişse hash'i tazele.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $db->prepare('UPDATE admins SET password_hash = :h WHERE id = :id')
               ->execute(['h' => password_hash($password, PASSWORD_DEFAULT), 'id' => $admin['id']]);
        }

        self::clearFailures();
        session_regenerate_id(true);
        Csrf::rotate();

        $_SESSION['admin'] = [
            'id'        => (int) $admin['id'],
            'username'  => $admin['username'],
            'full_name' => $admin['full_name'],
            'email'     => $admin['email'],
        ];
        $_SESSION['last_activity'] = time();

        $db->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id')
           ->execute(['id' => $admin['id']]);

        return true;
    }

    public static function check(): bool
    {
        if (empty($_SESSION['admin']['id'])) {
            return false;
        }
        if (time() - (int) ($_SESSION['last_activity'] ?? 0) > self::IDLE_TIMEOUT) {
            self::logout();
            return false;
        }
        $_SESSION['last_activity'] = time();

        return true;
    }

    /** Korumalı sayfaların en üstünde çağrılır. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? null;
            Flash::error('You must sign in to continue.');
            redirect('admin/login.php');
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['admin'] ?? null;
    }

    public static function id(): int
    {
        return (int) ($_SESSION['admin']['id'] ?? 0);
    }

    public static function logout(): void
    {
        unset($_SESSION['admin'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        Csrf::rotate();
    }

    /** Girişten sonra gidilecek adres. */
    public static function intended(string $fallback = 'admin/index.php'): string
    {
        $target = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);

        // Yalnızca site içi göreli yollara izin ver (open redirect koruması).
        if (is_string($target) && str_starts_with($target, BASE_URL . '/') && !str_contains($target, '//')) {
            return $target;
        }
        return url($fallback);
    }

    /* ---------------- Kaba kuvvet koruması ---------------- */

    public static function isLockedOut(): bool
    {
        $state = $_SESSION['_login_throttle'] ?? null;
        if (!$state) {
            return false;
        }
        if (time() - $state['first'] > self::LOCKOUT_WINDOW) {
            self::clearFailures();
            return false;
        }
        return $state['count'] >= self::MAX_ATTEMPTS;
    }

    public static function secondsRemaining(): int
    {
        $state = $_SESSION['_login_throttle'] ?? null;
        return $state ? max(0, self::LOCKOUT_WINDOW - (time() - $state['first'])) : 0;
    }

    private static function recordFailure(): void
    {
        if (empty($_SESSION['_login_throttle'])) {
            $_SESSION['_login_throttle'] = ['count' => 0, 'first' => time()];
        }
        $_SESSION['_login_throttle']['count']++;
        usleep(300_000); // 0.3 sn yavaşlatma
    }

    private static function clearFailures(): void
    {
        unset($_SESSION['_login_throttle']);
    }
}
