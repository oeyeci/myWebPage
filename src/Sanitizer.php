<?php
declare(strict_types=1);

namespace App;

/**
 * HTML temizleme.
 *
 * Not: İçerik yalnızca kimliği doğrulanmış yöneticiden gelir; buradaki temizlik
 * birincil savunma değil, derinlemesine savunmadır (ör. hesap ele geçirilirse
 * kalıcı XSS yükünü sınırlamak için).
 *
 *  - richHtml()  : Blog için. HTML serbest; script/olay yakalayıcıları temizlenir.
 *                  LaTeX ifadeleri ($...$, $$...$$) bozulmadan korunur.
 *  - basicHtml() : Aktiviteler için. Yalnızca temel biçimlendirme etiketleri.
 */
final class Sanitizer
{
    /** Aktiviteler modülünde izin verilen etiketler. */
    private const BASIC_TAGS = '<p><br><strong><b><em><i><u><ul><ol><li><a><h3><h4><blockquote><code>';

    /** richHtml() içinde tamamen kaldırılan etiketler (içerikleriyle birlikte). */
    private const FORBIDDEN_BLOCKS = ['script', 'style', 'object', 'embed', 'applet', 'form', 'base'];

    /** iframe'e yalnızca bu alan adlarından izin verilir. */
    private const IFRAME_ALLOWLIST = [
        'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com',
        'player.vimeo.com', 'www.google.com', 'maps.google.com',
    ];

    /** Blog gövdesi: zengin HTML + LaTeX korunur. */
    public static function richHtml(string $html): string
    {
        $html = self::stripForbiddenBlocks($html);
        $html = self::stripEventHandlers($html);
        $html = self::stripDangerousUrls($html);

        return self::filterIframes($html);
    }

    /** Aktivite açıklaması: sadece temel etiketler. */
    public static function basicHtml(string $html): string
    {
        $html = self::stripForbiddenBlocks($html);
        $html = strip_tags($html, self::BASIC_TAGS);
        $html = self::stripEventHandlers($html);

        return self::stripDangerousUrls($html);
    }

    /** Düz metin alanları (başlık, yazar adı vb.). */
    public static function text(?string $value, int $maxLength = 500): string
    {
        $value = trim(strip_tags((string) $value));
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';

        return mb_substr($value, 0, $maxLength);
    }

    /* ------------------------------------------------------------------ */

    /** <script>…</script> gibi blokları içerikleriyle beraber siler. */
    private static function stripForbiddenBlocks(string $html): string
    {
        foreach (self::FORBIDDEN_BLOCKS as $tag) {
            // Kapanış etiketi olan hâli
            $html = preg_replace("#<\s*{$tag}\b[^>]*>.*?<\s*/\s*{$tag}\s*>#is", '', $html) ?? $html;
            // Kapanışsız / bozuk hâli
            $html = preg_replace("#<\s*/?\s*{$tag}\b[^>]*>#i", '', $html) ?? $html;
        }
        return $html;
    }

    /** onclick, onerror, onload … özniteliklerini kaldırır. */
    private static function stripEventHandlers(string $html): string
    {
        // on... = "…" | '…' | tırnaksız
        return preg_replace(
            '#\son[a-z-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i',
            '',
            $html
        ) ?? $html;
    }

    /** javascript:, vbscript: ve data:text/html şemalarını etkisizleştirir. */
    private static function stripDangerousUrls(string $html): string
    {
        $patterns = [
            '#(href|src|action|formaction)\s*=\s*(["\']?)\s*(?:javascript|vbscript|livescript)\s*:#i',
            '#(href|src)\s*=\s*(["\']?)\s*data\s*:\s*text/html#i',
        ];
        foreach ($patterns as $pattern) {
            $html = preg_replace($pattern, '$1=$2#', $html) ?? $html;
        }
        return $html;
    }

    /** Yalnızca izinli alan adlarından iframe'lere geçit verir. */
    private static function filterIframes(string $html): string
    {
        return preg_replace_callback(
            '#<iframe\b[^>]*>(?:.*?</iframe>)?#is',
            static function (array $m): string {
                if (!preg_match('#\bsrc\s*=\s*["\']([^"\']+)["\']#i', $m[0], $src)) {
                    return '';
                }
                $host = parse_url($src[1], PHP_URL_HOST);
                return ($host !== null && in_array(strtolower($host), self::IFRAME_ALLOWLIST, true))
                    ? $m[0]
                    : '';
            },
            $html
        ) ?? '';
    }
}
