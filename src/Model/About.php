<?php
declare(strict_types=1);

namespace App\Model;

/**
 * "Hakkımda" sayfası: metin bölümleri + şablona yerleşen konumlu görseller.
 */
final class About extends BaseModel
{
    protected string $table = 'about_sections';
    protected array $sortable = ['id', 'sort_order'];

    private const FILLABLE = ['section_key', 'title', 'content', 'sort_order'];

    /** @return array<int,array<string,mixed>> */
    public function sections(): array
    {
        return $this->db->query('SELECT * FROM about_sections ORDER BY sort_order ASC, id ASC')->fetchAll();
    }

    public function section(string $key): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM about_sections WHERE section_key = :k LIMIT 1');
        $stmt->execute(['k' => $key]);

        return $stmt->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $data['sort_order'] ??= $this->nextSortOrder();

        return $this->insertRow($data, self::FILLABLE);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateRow($id, $data, self::FILLABLE);
    }

    /* ----------------------------- Görseller ----------------------------- */

    /** @return array<int,array<string,mixed>> */
    public function images(): array
    {
        return $this->db->query('SELECT * FROM about_images ORDER BY sort_order ASC, id ASC')->fetchAll();
    }

    /** Şablonun belirli bir yuvasındaki görsel (ör. 'about_right_top'). */
    public function imageAt(string $position): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM about_images WHERE position = :p ORDER BY sort_order ASC, id ASC LIMIT 1'
        );
        $stmt->execute(['p' => $position]);

        return $stmt->fetch() ?: null;
    }

    public function addImage(string $position, string $path, string $alt, int $w, int $h): int
    {
        $order = 1 + (int) $this->db->query('SELECT COALESCE(MAX(sort_order), 0) FROM about_images')->fetchColumn();

        $stmt = $this->db->prepare(
            'INSERT INTO about_images (position, file_path, alt_text, width, height, sort_order)
             VALUES (:p, :f, :a, :w, :h, :o)'
        );
        $stmt->execute(['p' => $position, 'f' => $path, 'a' => $alt, 'w' => $w, 'h' => $h, 'o' => $order]);

        return (int) $this->db->lastInsertId();
    }

    public function findImage(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM about_images WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public function deleteImage(int $id): bool
    {
        return $this->db->prepare('DELETE FROM about_images WHERE id = :id')->execute(['id' => $id]);
    }
}
