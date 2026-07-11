<?php
declare(strict_types=1);

namespace App\Model;

use App\BibTeXParser;
use PDOException;

/**
 * Yayınlar. Kayıtlar admin panelinde ham BibTeX olarak yapıştırılır,
 * BibTeXParser ile bileşenlerine ayrılır, ziyaretçi arayüzünde
 * IeeeFormatter ile IEEE biçiminde gösterilir.
 */
final class Publication extends BaseModel
{
    protected string $table = 'publications';
    protected array $sortable = ['id', 'year', 'title', 'sort_order'];

    public const TYPES = [
        'article'       => 'Journal Article',
        'inproceedings' => 'Conference Paper',
        'incollection'  => 'Book Chapter',
        'book'          => 'Book',
        'thesis'        => 'Thesis',
        'techreport'    => 'Technical Report',
        'misc'          => 'Other',
    ];

    private const FILLABLE = [
        'type', 'bibtex_key', 'raw_bibtex', 'title', 'authors', 'journal', 'booktitle',
        'publisher', 'address', 'year', 'volume', 'number', 'pages', 'doi', 'url', 'month',
    ];

    /**
     * Ham BibTeX metnini ayrıştırıp topluca kaydeder.
     *
     * @return array{inserted:int, skipped:int, warnings:string[]}
     */
    public function importBibtex(string $raw): array
    {
        $parser  = new BibTeXParser();
        $entries = $parser->parse($raw);

        $inserted = 0;
        $skipped  = 0;
        $warnings = $parser->warnings();

        foreach ($entries as $entry) {
            if ($this->existsByKey($entry['bibtex_key'])) {
                $skipped++;
                $warnings[] = "'{$entry['bibtex_key']}' is already saved; skipped.";
                continue;
            }
            try {
                $entry['sort_order'] = 0;
                $this->insertRow($entry, [...self::FILLABLE, 'sort_order']);
                $inserted++;
            } catch (PDOException $e) {
                $skipped++;
                $warnings[] = "'{$entry['bibtex_key']}' could not be saved: " . $e->getMessage();
            }
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'warnings' => $warnings];
    }

    public function existsByKey(string $key): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM publications WHERE bibtex_key = :k LIMIT 1');
        $stmt->execute(['k' => $key]);

        return (bool) $stmt->fetchColumn();
    }

    public function update(int $id, array $data): bool
    {
        if (isset($data['year'])) {
            $data['year'] = $data['year'] !== '' ? (int) $data['year'] : null;
        }
        if (!isset(self::TYPES[$data['type'] ?? ''])) {
            unset($data['type']);
        }

        return $this->updateRow($id, $data, self::FILLABLE);
    }

    /**
     * Yıla göre azalan, yıl içinde türe ve başlığa göre sıralı liste.
     *
     * @param string|null $type Yalnızca belirli bir türü getir (opsiyonel filtre)
     * @return array<int,array<string,mixed>>
     */
    public function listing(?string $type = null): array
    {
        $sql    = 'SELECT * FROM publications';
        $params = [];

        if ($type !== null && isset(self::TYPES[$type])) {
            $sql .= ' WHERE type = :t';
            $params['t'] = $type;
        }
        $sql .= ' ORDER BY year DESC, sort_order ASC, title ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Ziyaretçi sayfası için yıla göre gruplanmış liste.
     * @return array<int, array<int, array<string,mixed>>>  [2025 => [...], 2024 => [...]]
     */
    public function groupedByYear(?string $type = null): array
    {
        $grouped = [];
        foreach ($this->listing($type) as $row) {
            $grouped[(int) $row['year']][] = $row;
        }

        return $grouped;
    }

    /** Tür => adet (sekmelerdeki rozetler için). */
    public function countsByType(): array
    {
        $rows = $this->db->query('SELECT type, COUNT(*) AS n FROM publications GROUP BY type')->fetchAll();

        return array_column($rows, 'n', 'type');
    }

    /** İstatistik kartları için: toplam, ilk yıl, son yıl. */
    public function stats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total, MIN(year) AS first_year, MAX(year) AS last_year FROM publications'
        )->fetch();

        return $row ?: ['total' => 0, 'first_year' => null, 'last_year' => null];
    }
}
