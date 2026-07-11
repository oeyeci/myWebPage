<?php
declare(strict_types=1);

namespace App\Model;

/**
 * Yetenekler: kategori (Programlama, Araçlar, Araştırma Alanları…) altında
 * 0–100 arası yetkinlik seviyeleriyle listelenir.
 */
final class Skill extends BaseModel
{
    protected string $table = 'skills';
    protected array $sortable = ['id', 'name', 'level', 'sort_order'];

    private const FILLABLE = ['category_id', 'name', 'level', 'sort_order'];

    /**
     * @return array<int, array{id:int,name:string,icon:string,display:string,skills:array}>
     */
    public function grouped(): array
    {
        $rows = $this->db->query(
            'SELECT c.id AS cat_id, c.name AS cat_name, c.icon, c.display_as, c.sort_order AS cat_order,
                    s.id, s.name, s.level, s.sort_order
               FROM skill_categories c
          LEFT JOIN skills s ON s.category_id = c.id
           ORDER BY c.sort_order ASC, s.sort_order ASC, s.level DESC'
        )->fetchAll();

        $groups = [];
        foreach ($rows as $row) {
            $catId = (int) $row['cat_id'];

            $groups[$catId] ??= [
                'id'      => $catId,
                'name'    => $row['cat_name'],
                'icon'    => $row['icon'],
                'display' => $row['display_as'],
                'skills'  => [],
            ];

            if ($row['id'] !== null) {
                $groups[$catId]['skills'][] = [
                    'id'    => (int) $row['id'],
                    'name'  => $row['name'],
                    'level' => (int) $row['level'],
                ];
            }
        }

        return array_values($groups);
    }

    public function categories(): array
    {
        return $this->db->query('SELECT * FROM skill_categories ORDER BY sort_order ASC')->fetchAll();
    }

    public function create(array $data): int
    {
        $data['level']        = max(0, min(100, (int) ($data['level'] ?? 0)));
        $data['sort_order'] ??= $this->nextSortOrder();

        return $this->insertRow($data, self::FILLABLE);
    }

    public function update(int $id, array $data): bool
    {
        if (isset($data['level'])) {
            $data['level'] = max(0, min(100, (int) $data['level']));
        }

        return $this->updateRow($id, $data, self::FILLABLE);
    }

    public function createCategory(string $name, string $icon, string $displayAs): int
    {
        $order = 1 + (int) $this->db->query('SELECT COALESCE(MAX(sort_order),0) FROM skill_categories')->fetchColumn();

        $stmt = $this->db->prepare(
            'INSERT INTO skill_categories (name, icon, display_as, sort_order) VALUES (:n, :i, :d, :o)'
        );
        $stmt->execute([
            'n' => $name,
            'i' => $icon,
            'd' => in_array($displayAs, ['bar', 'tag', 'donut'], true) ? $displayAs : 'bar',
            'o' => $order,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function deleteCategory(int $id): bool
    {
        // skills.category_id ON DELETE CASCADE ile alt kayıtlar da silinir.
        return $this->db->prepare('DELETE FROM skill_categories WHERE id = :id')->execute(['id' => $id]);
    }
}
