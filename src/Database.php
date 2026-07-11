<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Tek örnekli (singleton) PDO bağlantısı.
 * Tüm sorgular hazırlanmış ifadelerle (prepared statements) çalışır.
 */
final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function pdo(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

        try {
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            if (APP_ENV === 'production') {
                error_log('DB connection failed: ' . $e->getMessage());
                http_response_code(503);
                exit('Could not connect to the database. Please try again later.');
            }
            throw new RuntimeException('Database connection error: ' . $e->getMessage(), 0, $e);
        }

        return self::$instance;
    }

    /** Klonlama ve deserialization engellenir. */
    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException('Singleton serileştirilemez.');
    }
}
