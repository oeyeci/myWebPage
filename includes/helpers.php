<?php
/**
 * Global yardımcı fonksiyonlar (view katmanı için kısa isimler).
 */
declare(strict_types=1);

/** XSS'e karşı güvenli çıktı. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Site içi mutlak URL üretir:  url('blog.php') => /oeyecioglu/blog.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return ASSET_URL . '/' . ltrim($path, '/');
}

/** Veritabanındaki göreli yolu (ör. "blog/x.jpg") tam URL'ye çevirir. */
function upload(?string $relative, ?string $fallback = null): string
{
    if ($relative === null || $relative === '') {
        return $fallback !== null ? asset($fallback) : asset('img/placeholder.svg');
    }
    return UPLOAD_URL . '/' . ltrim($relative, '/');
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

/** Aktif menü öğesini işaretlemek için. */
function nav_active(string $file): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === $file ? ' is-active' : '';
}

/** HTML etiketlerini sökerek güvenli bir özet üretir. */
function excerpt(?string $html, int $limit = 180): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $html)) ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit), " ,.;:-") . '…';
}

/** 2024-03-01 => 1 Mart 2024 */
function tr_date(?string $date, bool $withDay = true): string
{
    if (!$date || $date === '0000-00-00') {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $months = [1 => 'January', 'February', 'March', 'April', 'May', 'June',
               'July', 'August', 'September', 'October', 'November', 'December'];
    $m = $months[(int) date('n', $ts)];

    return $withDay
        ? $m . ' ' . date('j', $ts) . ', ' . date('Y', $ts)
        : $m . ' ' . date('Y', $ts);
}

/** Experience time span:  "March 2023 – Present" */
function date_range(?string $start, ?string $end, bool $isCurrent = false): string
{
    $from = tr_date($start, false);
    if ($isCurrent) {
        return $from . ' – Present';
    }
    $to = tr_date($end, false);
    return $to !== '' ? "$from – $to" : $from;
}

/** Builds a URL-friendly slug from a title (handles Turkish characters). */
function slugify(string $text): string
{
    $map = ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g',
            'ü' => 'u', 'Ü' => 'u', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c'];
    $text = strtr($text, $map);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';

    return trim($text, '-') ?: 'post-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

/** Eski form değerini geri doldurur. */
function old(string $key, string $default = ''): string
{
    return isset($_SESSION['_old'][$key]) ? (string) $_SESSION['_old'][$key] : $default;
}

function keep_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}
