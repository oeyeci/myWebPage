<?php
declare(strict_types=1);

namespace App;

/**
 * Bağımlılıksız BibTeX ayrıştırıcı.
 *
 * Tek bir metin bloğundaki birden çok kaydı okur; her kaydı
 * title / author / journal / year / volume / number / pages … alanlarına ayırır.
 *
 *   $parser  = new BibTeXParser();
 *   $entries = $parser->parse($rawBibtex);
 *
 * Dönen her eleman `publications` tablosunun kolonlarıyla birebir eşleşir.
 *
 * Desteklenenler:
 *  - {…} ve (…) ile açılan kayıtlar
 *  - iç içe süslü parantezler:  title = {The {ZXCOM} Software}
 *  - tırnaklı değerler:          year = "2019"
 *  - "#" ile birleştirilmiş değerler
 *  - LaTeX aksan makroları:      \"{o} \c{s} \u{g} {\i} \.{I} …
 *  - @comment / @preamble / @string blokları atlanır
 */
final class BibTeXParser
{
    /** Veritabanına yazılacak alanlar (diğerleri yok sayılır). */
    private const KNOWN_FIELDS = [
        'title', 'author', 'journal', 'booktitle', 'publisher', 'school',
        'institution', 'year', 'volume', 'number', 'pages', 'doi', 'url',
        'address', 'month', 'edition', 'series', 'note', 'issn', 'isbn',
    ];

    /** BibTeX kayıt türü => veritabanındaki tür. */
    private const TYPE_MAP = [
        'article'       => 'article',
        'inproceedings' => 'inproceedings',
        'conference'    => 'inproceedings',
        'proceedings'   => 'inproceedings',
        'incollection'  => 'incollection',
        'inbook'        => 'incollection',
        'book'          => 'book',
        'booklet'       => 'book',
        'phdthesis'     => 'thesis',
        'mastersthesis' => 'thesis',
        'techreport'    => 'techreport',
        'patent'        => 'misc',
        'misc'          => 'misc',
        'unpublished'   => 'misc',
    ];

    /** @var string[] Ayrıştırma sırasında biriken uyarılar. */
    private array $warnings = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function parse(string $input): array
    {
        $this->warnings = [];
        $input  = $this->normalizeInput($input);
        $length = strlen($input);
        $entries = [];
        $cursor = 0;

        while (($at = strpos($input, '@', $cursor)) !== false) {
            $pos = $at + 1;

            // Kayıt türü: @article, @inproceedings …
            while ($pos < $length && ctype_alpha($input[$pos])) {
                $pos++;
            }
            $rawType = strtolower(substr($input, $at + 1, $pos - $at - 1));

            while ($pos < $length && ctype_space($input[$pos])) {
                $pos++;
            }
            if ($pos >= $length || ($input[$pos] !== '{' && $input[$pos] !== '(')) {
                $cursor = $at + 1;
                continue;
            }

            $open  = $input[$pos];
            $close = $open === '{' ? '}' : ')';
            $end   = $this->matchDelimiter($input, $pos, $open, $close);

            if ($end === null) {
                $this->warnings[] = "Unclosed brace in '@{$rawType}' entry; entry skipped.";
                break;
            }

            $body   = substr($input, $pos + 1, $end - $pos - 1);
            $cursor = $end + 1;

            if (in_array($rawType, ['comment', 'preamble', 'string'], true)) {
                continue;
            }
            if ($rawType === '') {
                continue;
            }

            $entry = $this->buildEntry($rawType, $body, substr($input, $at, $end - $at + 1));
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }

        if ($entries === [] && trim($input) !== '') {
            $this->warnings[] = 'No valid BibTeX entry found in the input (expected @article{…}).';
        }

        return $entries;
    }

    /** @return string[] */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /* ================================================================
     |  Kayıt gövdesi
     * =============================================================== */

    private function buildEntry(string $rawType, string $body, string $rawSource): ?array
    {
        $comma = strpos($body, ',');
        if ($comma === false) {
            // Alanı olmayan kayıt (@misc{key}) — anlamsız, atla.
            $this->warnings[] = "No fields in '@{$rawType}' entry; skipped.";
            return null;
        }

        $citeKey = trim(substr($body, 0, $comma));
        $fields  = $this->parseFields(substr($body, $comma + 1));

        if (empty($fields['title'])) {
            $this->warnings[] = "No 'title' field in '{$citeKey}' entry; skipped.";
            return null;
        }

        $authorsRaw = $fields['author'] ?? '';
        $authors    = $this->splitAuthors($authorsRaw);

        $year = isset($fields['year']) ? (int) preg_replace('/\D/', '', $fields['year']) : 0;

        return [
            'type'        => self::TYPE_MAP[$rawType] ?? 'misc',
            'bibtex_key'  => $citeKey !== '' ? mb_substr($citeKey, 0, 190) : 'ref-' . substr(md5($rawSource), 0, 10),
            'raw_bibtex'  => trim($rawSource),
            'title'       => $this->clean($fields['title']),
            'authors'     => implode('; ', $authors),
            'journal'     => $this->clean($fields['journal'] ?? ''),
            'booktitle'   => $this->clean($fields['booktitle'] ?? ''),
            'publisher'   => $this->clean($fields['publisher'] ?? $fields['institution'] ?? $fields['school'] ?? ''),
            'address'     => $this->clean($fields['address'] ?? ''),
            'year'        => $year > 1800 && $year < 2200 ? $year : null,
            'volume'      => $this->clean($fields['volume'] ?? ''),
            'number'      => $this->clean($fields['number'] ?? ''),
            'pages'       => $this->normalizePages($fields['pages'] ?? ''),
            'doi'         => $this->normalizeDoi($fields['doi'] ?? ''),
            'url'         => $this->cleanUrl($fields['url'] ?? ''),
            'month'       => $this->clean($fields['month'] ?? ''),
        ];
    }

    /**
     * "field = value, field = value" dizisini çözer.
     *
     * @return array<string,string>  Ham (temizlenmemiş) değerler
     */
    private function parseFields(string $body): array
    {
        $fields = [];
        $length = strlen($body);
        $i      = 0;

        while ($i < $length) {
            // Ayırıcıları ve boşlukları atla
            while ($i < $length && (ctype_space($body[$i]) || $body[$i] === ',')) {
                $i++;
            }
            if ($i >= $length) {
                break;
            }

            // Alan adı
            $start = $i;
            while ($i < $length && (ctype_alnum($body[$i]) || $body[$i] === '_' || $body[$i] === '-')) {
                $i++;
            }
            $name = strtolower(substr($body, $start, $i - $start));
            if ($name === '') {
                $i++; // beklenmeyen karakter, ilerle
                continue;
            }

            while ($i < $length && ctype_space($body[$i])) {
                $i++;
            }
            if ($i >= $length || $body[$i] !== '=') {
                continue; // "=" yok → bozuk alan, sonraki virgülden devam
            }
            $i++; // '=' atlandı

            // Değer (# ile birleştirilmiş parçalar dahil)
            $value = '';
            while (true) {
                while ($i < $length && ctype_space($body[$i])) {
                    $i++;
                }
                $value .= $this->readValue($body, $i);

                while ($i < $length && ctype_space($body[$i])) {
                    $i++;
                }
                if ($i < $length && $body[$i] === '#') {
                    $i++;
                    continue;
                }
                break;
            }

            if (in_array($name, self::KNOWN_FIELDS, true)) {
                $fields[$name] = $value;
            }
        }

        return $fields;
    }

    /** İmleci ($i referansla ilerletir) bulunduğu yerdeki tek bir değeri okur. */
    private function readValue(string $body, int &$i): string
    {
        $length = strlen($body);
        if ($i >= $length) {
            return '';
        }

        $char = $body[$i];

        if ($char === '{') {
            $end = $this->matchDelimiter($body, $i, '{', '}');
            if ($end === null) {
                $value = substr($body, $i + 1);
                $i     = $length;
                return $value;
            }
            $value = substr($body, $i + 1, $end - $i - 1);
            $i     = $end + 1;
            return $value;
        }

        if ($char === '"') {
            $depth = 0;
            $j     = $i + 1;
            while ($j < $length) {
                if ($body[$j] === '\\') {
                    $j += 2;
                    continue;
                }
                if ($body[$j] === '{') {
                    $depth++;
                } elseif ($body[$j] === '}') {
                    $depth--;
                } elseif ($body[$j] === '"' && $depth === 0) {
                    break;
                }
                $j++;
            }
            $value = substr($body, $i + 1, $j - $i - 1);
            $i     = min($j + 1, $length);
            return $value;
        }

        // Tırnaksız değer: sayı ya da @string kısaltması
        $start = $i;
        while ($i < $length && $body[$i] !== ',' && $body[$i] !== '#' && !ctype_space($body[$i])) {
            $i++;
        }
        return substr($body, $start, $i - $start);
    }

    /** $open konumundaki açılış karakterinin eşleşen kapanışını bulur. */
    private function matchDelimiter(string $s, int $openPos, string $open, string $close): ?int
    {
        $depth  = 0;
        $length = strlen($s);

        for ($i = $openPos; $i < $length; $i++) {
            if ($s[$i] === '\\') {
                $i++; // kaçış: sonraki karakteri yut
                continue;
            }
            if ($s[$i] === $open) {
                $depth++;
            } elseif ($s[$i] === $close) {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return null;
    }

    /* ================================================================
     |  Yazar adları
     * =============================================================== */

    /**
     * "Gulay Dereli and Onder Eyecioglu and Misirlioglu, Banu S."
     *   => ['Gulay Dereli', 'Onder Eyecioglu', 'Banu S. Misirlioglu']
     *
     * @return string[]
     */
    public function splitAuthors(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts  = [];
        $buffer = '';
        $depth  = 0;
        $length = strlen($raw);

        for ($i = 0; $i < $length; $i++) {
            $char = $raw[$i];

            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth = max(0, $depth - 1);
            }

            // Süslü parantez dışındaki " and " ayırıcı sayılır
            if ($depth === 0
                && ($char === 'a' || $char === 'A')
                && $i > 0 && ctype_space($raw[$i - 1])
                && strcasecmp(substr($raw, $i, 3), 'and') === 0
                && ($i + 3 >= $length || ctype_space($raw[$i + 3]))
            ) {
                $parts[]  = $buffer;
                $buffer   = '';
                $i       += 2;
                continue;
            }
            $buffer .= $char;
        }
        $parts[] = $buffer;

        $authors = [];
        foreach ($parts as $part) {
            $name = $this->normalizeName($part);
            if ($name !== '') {
                $authors[] = $name;
            }
        }

        return $authors;
    }

    /** "Soyad, Ad" / "Ad Soyad" biçimlerini "Ad Soyad" olarak normalleştirir. */
    private function normalizeName(string $raw): string
    {
        $raw = trim($this->clean($raw));
        if ($raw === '' || strcasecmp($raw, 'others') === 0) {
            return $raw === '' ? '' : 'et al.';
        }

        // "von Last, Jr, First"  →  en fazla 3 parça
        $segments = array_map('trim', explode(',', $raw));

        if (count($segments) === 1) {
            return preg_replace('/\s+/u', ' ', $segments[0]) ?? $segments[0];
        }

        $last  = $segments[0];
        $first = end($segments);
        $jr    = count($segments) === 3 ? $segments[1] : '';

        $name = trim("$first $last");
        if ($jr !== '') {
            $name .= ", $jr";
        }

        return preg_replace('/\s+/u', ' ', $name) ?? $name;
    }

    /* ================================================================
     |  Değer temizleme (LaTeX -> UTF-8)
     * =============================================================== */

    /** Aksan makrosu => taban harf => sonuç. */
    private const ACCENTS = [
        '"' => ['a' => 'ä', 'e' => 'ë', 'i' => 'ï', 'o' => 'ö', 'u' => 'ü', 'y' => 'ÿ',
                'A' => 'Ä', 'E' => 'Ë', 'I' => 'Ï', 'O' => 'Ö', 'U' => 'Ü'],
        "'" => ['a' => 'á', 'e' => 'é', 'i' => 'í', 'o' => 'ó', 'u' => 'ú', 'c' => 'ć',
                's' => 'ś', 'n' => 'ń', 'z' => 'ź', 'y' => 'ý',
                'A' => 'Á', 'E' => 'É', 'I' => 'Í', 'O' => 'Ó', 'U' => 'Ú', 'C' => 'Ć'],
        '`' => ['a' => 'à', 'e' => 'è', 'i' => 'ì', 'o' => 'ò', 'u' => 'ù',
                'A' => 'À', 'E' => 'È', 'O' => 'Ò', 'U' => 'Ù'],
        '^' => ['a' => 'â', 'e' => 'ê', 'i' => 'î', 'o' => 'ô', 'u' => 'û',
                'A' => 'Â', 'E' => 'Ê', 'I' => 'Î', 'O' => 'Ô', 'U' => 'Û'],
        '~' => ['a' => 'ã', 'n' => 'ñ', 'o' => 'õ', 'A' => 'Ã', 'N' => 'Ñ', 'O' => 'Õ'],
        'c' => ['c' => 'ç', 's' => 'ş', 'C' => 'Ç', 'S' => 'Ş', 't' => 'ţ'],   // sedilla
        'u' => ['g' => 'ğ', 'G' => 'Ğ', 'a' => 'ă', 'e' => 'ĕ'],               // kısa (breve)
        'v' => ['c' => 'č', 's' => 'š', 'z' => 'ž', 'C' => 'Č', 'S' => 'Š', 'Z' => 'Ž'],
        '.' => ['I' => 'İ', 'z' => 'ż', 'e' => 'ė', 'Z' => 'Ż'],               // üst nokta
        'H' => ['o' => 'ő', 'u' => 'ű'],
        '=' => ['a' => 'ā', 'e' => 'ē', 'i' => 'ī', 'o' => 'ō', 'u' => 'ū'],
    ];

    private const SINGLE_MACROS = [
        '\\i' => 'ı', '\\j' => 'ȷ', '\\ss' => 'ß', '\\aa' => 'å', '\\AA' => 'Å',
        '\\ae' => 'æ', '\\AE' => 'Æ', '\\oe' => 'œ', '\\OE' => 'Œ',
        '\\o' => 'ø', '\\O' => 'Ø', '\\l' => 'ł', '\\L' => 'Ł',
    ];

    public function clean(string $value): string
    {
        if ($value === '') {
            return '';
        }

        // Kaçışlı süslü parantezleri geçici olarak koru
        $value = strtr($value, ['\\{' => "\x01", '\\}' => "\x02", '\\$' => "\x03"]);

        $accentCallback = static function (array $m): string {
            $base = $m[2] === '\\i' ? 'i' : ($m[2] === '\\j' ? 'j' : $m[2]);
            return self::ACCENTS[$m[1]][$base] ?? $base;
        };

        // 1a) Noktalama aksanları:  \"{o}   \"o   \'e   \.{I}
        $value = preg_replace_callback(
            '/\\\\([\'"`^~.=])\s*(?:\{\s*(\\\\i|\\\\j|[a-zA-Z])\s*\}|(\\\\i|\\\\j|[a-zA-Z]))/u',
            static fn(array $m): string => $accentCallback([1 => $m[1], 2 => $m[2] !== '' ? $m[2] : $m[3]]),
            $value
        ) ?? $value;

        // 1b) Harf aksanları (\c \u \v \H): \cite, \vspace gibi makrolarla karışmasın diye
        //     ya süslü parantez ya da araya boşluk zorunlu tutulur.
        $value = preg_replace_callback(
            '/\\\\([cuvH])(?:\{\s*([a-zA-Z])\s*\}|\s+([a-zA-Z])(?![a-zA-Z]))/u',
            static fn(array $m): string => $accentCallback([1 => $m[1], 2 => ($m[2] !== '' ? $m[2] : ($m[3] ?? ''))]),
            $value
        ) ?? $value;

        // 2) \ss \i \o …  (uzun makrolar önce denenmeli: \oe, \o'dan önce)
        $macros = self::SINGLE_MACROS;
        uksort($macros, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        foreach ($macros as $macro => $char) {
            $value = preg_replace('/' . preg_quote($macro, '/') . '(?![a-zA-Z])\s*(?:\{\})?/u', $char, $value) ?? $value;
        }

        // 3) Kaçışlı özel karakterler
        $value = strtr($value, ['\\&' => '&', '\\%' => '%', '\\_' => '_', '\\#' => '#', '~' => ' ']);

        // 4) Metin biçimlendirme makroları (\emph{x} → x)
        $value = preg_replace('/\\\\(?:emph|textit|textbf|textrm|texttt|mbox|text)\s*/u', '', $value) ?? $value;

        // 5) Artakalan gruplama parantezleri
        $value = str_replace(['{', '}'], '', $value);

        // 6) Tipografi
        $value = strtr($value, ['---' => '—', '--' => '–', "``" => '“', "''" => '”']);

        // Korunan karakterleri geri koy
        $value = strtr($value, ["\x01" => '{', "\x02" => '}', "\x03" => '$']);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function normalizePages(string $pages): string
    {
        $pages = $this->clean($pages);
        // "29-36", "29--36", "29 – 36"  →  "29–36"
        $pages = preg_replace('/\s*[-–—]+\s*/u', '–', $pages) ?? $pages;

        return trim($pages, " –");
    }

    private function normalizeDoi(string $doi): string
    {
        $doi = $this->clean($doi);
        $doi = preg_replace('#^(?:https?://)?(?:dx\.)?doi\.org/#i', '', $doi) ?? $doi;

        return preg_replace('/^doi:\s*/i', '', $doi) ?? $doi;
    }

    private function cleanUrl(string $url): string
    {
        $url = trim($this->clean($url));
        if ($url === '') {
            return '';
        }
        return preg_match('#^https?://#i', $url) === 1 ? $url : '';
    }

    /** BOM, Windows satır sonları ve yorum satırları. */
    private function normalizeInput(string $input): string
    {
        $input = str_replace(["\r\n", "\r", "\xEF\xBB\xBF"], ["\n", "\n", ''], $input);

        // Kayıt dışındaki % ile başlayan yorum satırları
        return preg_replace('/^\s*%.*$/m', '', $input) ?? $input;
    }
}
