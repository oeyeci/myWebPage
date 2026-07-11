<?php
declare(strict_types=1);

namespace App;

/**
 * Tek kullanımlık bildirim mesajları (yönlendirme sonrası gösterilir).
 */
final class Flash
{
    private const KEY = '_flash';

    public static function add(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    public static function info(string $message): void
    {
        self::add('info', $message);
    }

    /** Mesajları döndürür ve oturumdan siler. */
    public static function pull(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);

        return $messages;
    }

    public static function render(): string
    {
        $html = '';
        foreach (self::pull() as $flash) {
            $html .= sprintf(
                '<div class="alert alert--%s" role="alert">%s</div>',
                e($flash['type']),
                e($flash['message'])
            );
        }
        return $html;
    }
}
