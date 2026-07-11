<?php
declare(strict_types=1);

namespace App\Model;

use App\Database;
use PDO;

/**
 * Ortak CRUD davranışı. Tablo/kolon adları yalnızca alt sınıflardan gelir,
 * hiçbir zaman kullanıcı girdisinden alınmaz.
 */
abstract class BaseModel
{
    protected PDO $db;
    protected string $table;

    /** Sıralamaya izin verilen kolonlar (SQL enjeksiyonuna karşı beyaz liste). */
    protected array $sortable = ['id'];

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(string $column = 'id', string $direction = 'ASC'): array
    {
        $column    = in_array($column, $this->sortable, true) ? $column : 'id';
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        return $this->db->query("SELECT * FROM {$this->table} ORDER BY {$column} {$direction}")->fetchAll();
    }

    public function delete(int $id): bool
    {
        return $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id")->execute(['id' => $id]);
    }

    public function count(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
    }

    /** Yeni kayıt için bir sonraki sıra numarası. */
    protected function nextSortOrder(): int
    {
        return 1 + (int) $this->db->query("SELECT COALESCE(MAX(sort_order), 0) FROM {$this->table}")->fetchColumn();
    }

    /**
     * Yalnızca $allowed listesindeki anahtarları alarak INSERT çalıştırır.
     * @return int Eklenen kaydın id'si
     */
    protected function insertRow(array $data, array $allowed): int
    {
        $data    = array_intersect_key($data, array_flip($allowed));
        $columns = array_keys($data);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            implode(', ', array_map(static fn(string $c): string => ':' . $c, $columns))
        );
        $this->db->prepare($sql)->execute($data);

        return (int) $this->db->lastInsertId();
    }

    protected function updateRow(int $id, array $data, array $allowed): bool
    {
        $data = array_intersect_key($data, array_flip($allowed));
        if ($data === []) {
            return false;
        }

        $assignments = implode(', ', array_map(static fn(string $c): string => "$c = :$c", array_keys($data)));
        $data['id']  = $id;

        return $this->db->prepare("UPDATE {$this->table} SET {$assignments} WHERE id = :id")->execute($data);
    }

    /** Sürükle-bırak sıralaması: [id => sort_order] */
    public function reorder(array $positions): void
    {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET sort_order = :o WHERE id = :id");
        $this->db->beginTransaction();
        try {
            foreach ($positions as $id => $order) {
                $stmt->execute(['o' => (int) $order, 'id' => (int) $id]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
