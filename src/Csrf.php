<?php
declare(strict_types=1);

namespace App;

/**
 * Oturum başına tek bir CSRF jetonu üretir; hash_equals ile sabit zamanlı doğrular.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** Formlara doğrudan gömülecek gizli alan. */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function check(?string $token): bool
    {
        return is_string($token)
            && !empty($_SESSION[self::KEY])
            && hash_equals($_SESSION[self::KEY], $token);
    }

    /**
     * POST isteklerinde çağrılır. Jeton geçersizse isteği 419 ile sonlandırır.
     */
    public static function verify(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        if (!self::check($_POST['csrf_token'] ?? null)) {
            http_response_code(419);
            exit('Session verification failed (CSRF). Please refresh the page and try again.');
        }
    }

    /** Oturum sabitlemesine karşı: giriş/çıkışta jetonu tazeler. */
    public static function rotate(): void
    {
        $_SESSION[self::KEY] = bin2hex(random_bytes(32));
    }
}
