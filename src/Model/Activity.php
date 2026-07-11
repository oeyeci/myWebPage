<?php
declare(strict_types=1);

namespace App\Model;

/**
 * Aktiviteler: konferanslar, projeler, hakemlikler, davetli konuşmalar,
 * patentler ve danışmanlığı yürütülen tezler. Her kayıt görsel + metin içerir.
 */
final class Activity extends BaseModel
{
    protected string $table = 'activities';
    protected array $sortable = ['id', 'title', 'activity_date', 'sort_order'];

    public const TYPES = [
        'conference' => 'Conference',
        'project'    => 'Project',
        'review'     => 'Editorial / Review',
        'talk'       => 'Invited Talk',
        'patent'     => 'Patent',
        'thesis'     => 'Thesis Supervision',
    ];

    private const FILLABLE = [
        'title', 'activity_type', 'image', 'description',
        'location', 'activity_date', 'link', 'sort_order',
    ];

    /** @return array<int,array<string,mixed>> */
    public function listing(?string $type = null): array
    {
        $sql    = 'SELECT * FROM activities';
        $params = [];

        if ($type !== null && isset(self::TYPES[$type])) {
            $sql .= ' WHERE activity_type = :t';
            $params['t'] = $type;
        }
        $sql .= ' ORDER BY sort_order ASC, activity_date DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function countsByType(): array
    {
        $rows = $this->db->query('SELECT activity_type, COUNT(*) AS n FROM activities GROUP BY activity_type')->fetchAll();

        return array_column($rows, 'n', 'activity_type');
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

    private function normalize(array $data): array
    {
        if (!isset(self::TYPES[$data['activity_type'] ?? ''])) {
            $data['activity_type'] = 'conference';
        }
        if (empty($data['activity_date'])) {
            $data['activity_date'] = null;
        }
        if (empty($data['link']) || !preg_match('#^https?://#i', (string) $data['link'])) {
            $data['link'] = null;
        }

        return $data;
    }
}
