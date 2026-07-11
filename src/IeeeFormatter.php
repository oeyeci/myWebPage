<?php
declare(strict_types=1);

namespace App;

/**
 * `publications` satırlarını IEEE atıf biçimine dönüştürür.
 *
 * Dergi makalesi:
 *   Ö. Eyecioğlu, M. Kılıç, and Z. G. Özdemir, "Başlık," Dergi Adı, vol. 6, no. 4,
 *   pp. 787–802, 2018, doi: 10.xxxx/yyyy.
 *
 * Konferans bildirisi:
 *   B. Hangün and Ö. Eyecioğlu, "Başlık," in Proc. ICRERA, Brasov, Romania, 2019, pp. 34–41.
 *
 * IEEE kuralı: altıdan fazla yazar varsa yalnızca ilk yazar yazılır ve "et al." eklenir.
 */
final class IeeeFormatter
{
    private const MAX_AUTHORS = 6;

    /** Tam atıf (HTML). Dergi/kitap adı <em> ile italik verilir. */
    public static function format(array $pub): string
    {
        $authors = self::authors((string) ($pub['authors'] ?? ''));
        $title   = \e(rtrim((string) ($pub['title'] ?? ''), " .,"));
        $year    = trim((string) ($pub['year'] ?? ''));

        $parts = [];
        if ($authors !== '') {
            $parts[] = rtrim($authors, ',') . ',';
        }
        if ($title !== '') {
            $parts[] = '&ldquo;' . $title . ',&rdquo;';
        }

        $body = match ($pub['type'] ?? 'misc') {
            'article'       => self::journalTail($pub, $year),
            'inproceedings' => self::proceedingsTail($pub, $year),
            'incollection'  => self::chapterTail($pub, $year),
            'book'          => self::bookTail($pub, $year),
            'thesis'        => self::thesisTail($pub, $year),
            'techreport'    => self::reportTail($pub, $year),
            default         => self::miscTail($pub, $year),
        };

        $citation = trim(implode(' ', $parts) . ' ' . $body);
        $citation = rtrim($citation, ' ,');

        if (!str_ends_with($citation, '.')) {
            $citation .= '.';
        }

        return self::appendDoi($citation, $pub);
    }

    /** Panoya kopyalanabilir düz metin (HTML etiketi ve varlık içermez). */
    public static function plain(array $pub): string
    {
        $html = self::format($pub);
        $text = strip_tags($html);

        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /* ------------------------------------------------------------------
     |  Tür bazlı kuyruklar
     * ----------------------------------------------------------------- */

    private static function journalTail(array $pub, string $year): string
    {
        $out = self::italic($pub['journal'] ?? '');

        $out .= self::segment('vol. ', $pub['volume'] ?? '');
        $out .= self::segment('no. ', $pub['number'] ?? '');
        $out .= self::segment(self::pagePrefix($pub['pages'] ?? ''), $pub['pages'] ?? '');
        $out .= self::segment('', $year);

        return ltrim($out, ', ');
    }

    private static function proceedingsTail(array $pub, string $year): string
    {
        $venue = (string) ($pub['booktitle'] ?? '');
        if ($venue === '') {
            $venue = (string) ($pub['journal'] ?? '');
        }
        // "Proceedings of the …" zaten yazılmışsa tekrar "Proc." eklemeyelim.
        $needsProc = $venue !== '' && !preg_match('/^\s*(in\s+)?proc/i', $venue);
        $out = $venue !== ''
            ? 'in ' . ($needsProc ? 'Proc. ' : '') . self::italic($venue)
            : '';

        $out .= self::segment('', $pub['address'] ?? '');
        $out .= self::segment('', $year);
        $out .= self::segment(self::pagePrefix($pub['pages'] ?? ''), $pub['pages'] ?? '');

        return ltrim($out, ', ');
    }

    private static function chapterTail(array $pub, string $year): string
    {
        $out  = !empty($pub['booktitle']) ? 'in ' . self::italic((string) $pub['booktitle']) : '';
        $out .= self::segment('', $pub['address'] ?? '');
        $out .= self::segment('', $pub['publisher'] ?? '');
        $out .= self::segment('', $year);
        $out .= self::segment(self::pagePrefix($pub['pages'] ?? ''), $pub['pages'] ?? '');

        return ltrim($out, ', ');
    }

    private static function bookTail(array $pub, string $year): string
    {
        $out = '';
        if (!empty($pub['address'])) {
            $out .= \e($pub['address']) . ': ';
        }
        $out .= \e((string) ($pub['publisher'] ?? ''));
        if ($year !== '') {
            $out .= ($out !== '' ? ', ' : '') . $year;
        }

        return $out;
    }

    private static function thesisTail(array $pub, string $year): string
    {
        $out = 'Ph.D. dissertation';
        $out .= self::segment('', $pub['publisher'] ?? '');
        $out .= self::segment('', $pub['address'] ?? '');
        $out .= self::segment('', $year);

        return $out;
    }

    private static function reportTail(array $pub, string $year): string
    {
        $out  = \e((string) ($pub['publisher'] ?? ''));
        $out .= self::segment('Rep. ', $pub['number'] ?? '');
        $out .= self::segment('', $year);

        return ltrim($out, ', ');
    }

    private static function miscTail(array $pub, string $year): string
    {
        $out = self::italic((string) (($pub['journal'] ?? '') ?: ($pub['booktitle'] ?? '')));
        $out .= self::segment('', $pub['publisher'] ?? '');
        $out .= self::segment('', $year);

        return ltrim($out, ', ');
    }

    /* ------------------------------------------------------------------
     |  Parçalar
     * ----------------------------------------------------------------- */

    /** "Önder Eyecioğlu; Mehmet Kılıç" => "Ö. Eyecioğlu and M. Kılıç" */
    public static function authors(string $stored): string
    {
        $names = array_values(array_filter(array_map('trim', explode(';', $stored)), static fn($n) => $n !== ''));
        if ($names === []) {
            return '';
        }

        $etAl = false;
        if (count($names) > self::MAX_AUTHORS) {
            $names = [$names[0]];
            $etAl  = true;
        }

        $formatted = array_map([self::class, 'initialize'], $names);

        if ($etAl) {
            return \e($formatted[0]) . ' <em>et al.</em>';
        }

        $count = count($formatted);
        if ($count === 1) {
            return \e($formatted[0]);
        }
        if ($count === 2) {
            return \e($formatted[0]) . ' and ' . \e($formatted[1]);
        }

        $last = array_pop($formatted);
        $head = implode(', ', array_map('e', $formatted));

        return $head . ', and ' . \e($last);
    }

    /** "Zeynep Güven Özdemir" => "Z. G. Özdemir" */
    public static function initialize(string $fullName): string
    {
        $fullName = trim(preg_replace('/\s+/u', ' ', $fullName) ?? $fullName);
        if ($fullName === '' || $fullName === 'et al.') {
            return $fullName;
        }

        // Soyad, unvan eki ("Jr.") varsa ayır
        $suffix = '';
        if (str_contains($fullName, ',')) {
            [$fullName, $suffix] = array_map('trim', explode(',', $fullName, 2));
        }

        $parts = explode(' ', $fullName);
        if (count($parts) === 1) {
            return $parts[0] . ($suffix !== '' ? ", $suffix" : '');
        }

        $surname  = array_pop($parts);
        $initials = [];

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            // "van", "de", "von" gibi ekler kısaltılmaz
            if (mb_strtolower($part, 'UTF-8') === $part && mb_strlen($part) <= 3) {
                $initials[] = $part;
                continue;
            }
            // Zaten kısaltılmışsa ("Ö.") olduğu gibi bırak
            $initials[] = str_ends_with($part, '.')
                ? $part
                : mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8') . '.';
        }

        $name = implode(' ', $initials) . ' ' . $surname;

        return trim($name) . ($suffix !== '' ? ", $suffix" : '');
    }

    /** "pp. " ya da tek sayfaysa "p. " */
    private static function pagePrefix(string $pages): string
    {
        if (trim($pages) === '') {
            return '';
        }
        return str_contains($pages, '–') ? 'pp. ' : 'p. ';
    }

    /** Boş değerleri atlayarak ", önek değer" ekler. */
    private static function segment(string $prefix, string|int|null $value): string
    {
        $value = trim((string) $value);

        return $value === '' ? '' : ', ' . $prefix . \e($value);
    }

    private static function italic(string $text): string
    {
        $text = trim($text);

        return $text === '' ? '' : '<em>' . \e($text) . '</em>';
    }

    private static function appendDoi(string $citation, array $pub): string
    {
        $doi = trim((string) ($pub['doi'] ?? ''));
        if ($doi !== '') {
            $href = 'https://doi.org/' . rawurlencode($doi);
            return rtrim($citation, '.') . ', doi: <a href="' . \e($href) . '" target="_blank" rel="noopener noreferrer">'
                . \e($doi) . '</a>.';
        }

        $url = trim((string) ($pub['url'] ?? ''));
        if ($url !== '') {
            return rtrim($citation, '.') . '. [Çevrimiçi]. Erişim: <a href="' . \e($url)
                . '" target="_blank" rel="noopener noreferrer">' . \e($url) . '</a>';
        }

        return $citation;
    }
}
