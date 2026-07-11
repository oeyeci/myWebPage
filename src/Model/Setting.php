<?php
declare(strict_types=1);

namespace App\Model;

/**
 * Anahtar/değer site ayarları. Tüm satırlar bir kez okunup bellekte tutulur.
 */
final class Setting extends BaseModel
{
    protected string $table = 'settings';

    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** @return array<string,string> */
    public function map(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $rows = $this->db->query('SELECT setting_key, setting_value FROM settings')->fetchAll();

        self::$cache = array_column($rows, 'setting_value', 'setting_key');

        return self::$cache;
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->map()[$key] ?? $default;
    }

    /** @param array<string,string> $values */
    public function saveMany(array $values): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );

        $this->db->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $stmt->execute(['k' => $key, 'v' => (string) $value]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        self::$cache = null;
    }
}
