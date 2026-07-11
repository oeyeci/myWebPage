<?php
declare(strict_types=1);

namespace App\Model;

/**
 * Akademik unvanlar, idari görevler, iş deneyimi ve akademik hizmet kayıtları.
 * Zaman tüneli görünümü için kategori bazında, yeniden eskiye sıralanır.
 */
final class Experience extends BaseModel
{
    protected string $table = 'experiences';
    protected array $sortable = ['id', 'sort_order', 'start_date'];

    public const CATEGORIES = [
        'academic'       => 'Academic Positions',
        'administrative' => 'Administrative Duties',
        'work'           => 'Industry Experience',
        'service'        => 'Academic Service',
    ];

    private const FILLABLE = [
        'category', 'title', 'organization', 'location',
        'start_date', 'end_date', 'is_current', 'description', 'sort_order',
    ];

    /**
     * Kategori => kayıtlar (her kategori kendi içinde kronolojik, yeniden eskiye).
     * @return array<string, array<int, array<string,mixed>>>
     */
    public function grouped(): array
    {
        $rows = $this->db->query(
            'SELECT * FROM experiences
              ORDER BY sort_order ASC, is_current DESC, start_date DESC, id DESC'
        )->fetchAll();

        $grouped = array_fill_keys(array_keys(self::CATEGORIES), []);
        foreach ($rows as $row) {
            $grouped[$row['category']][] = $row;
        }

        return array_filter($grouped, static fn(array $items): bool => $items !== []);
    }

    /** @return array<int,array<string,mixed>> */
    public function byCategory(string $category): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM experiences WHERE category = :c
              ORDER BY sort_order ASC, is_current DESC, start_date DESC'
        );
        $stmt->execute(['c' => $category]);

        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $data['sort_order'] ??= $this->nextSortOrder();

        return $this->insertRow($this->normalize($data), self::FILLABLE);
    }

    public function update(int $id, array $data): bool
    {
        return $this->updateRow($id, $this->normalize($data), self::FILLABLE);
    }

    /** "Devam ediyor" işaretliyse bitiş tarihi anlamsızdır. */
    private function normalize(array $data): array
    {
        $data['is_current'] = !empty($data['is_current']) ? 1 : 0;

        if ($data['is_current'] === 1 || empty($data['end_date'])) {
            $data['end_date'] = null;
        }
        if (empty($data['start_date'])) {
            $data['start_date'] = null;
        }
        if (!isset(self::CATEGORIES[$data['category'] ?? ''])) {
            $data['category'] = 'academic';
        }

        return $data;
    }
}
