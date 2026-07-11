<?php
declare(strict_types=1);

namespace App\Model;

/**
 * İletişim formundan gelen mesajlar.
 */
final class Message extends BaseModel
{
    protected string $table = 'messages';
    protected array $sortable = ['id', 'created_at', 'is_read'];

    /** Aynı oturumdan art arda gönderim engeli (saniye). */
    private const THROTTLE_SECONDS = 60;

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO messages (name, email, subject, message, ip_address, user_agent)
             VALUES (:name, :email, :subject, :message, :ip, :ua)'
        );
        $stmt->execute([
            'name'    => $data['name'],
            'email'   => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            // Cloudflare (ve benzeri proxy'ler) arkasında gerçek ziyaretçi IP'si
            // CF-Connecting-IP başlığındadır; REMOTE_ADDR Cloudflare'in IP'sini gösterir.
            'ip'      => substr((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            'ua'      => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function latest(int $limit = 50): array
    {
        $stmt = $this->db->prepare('SELECT * FROM messages ORDER BY created_at DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function unreadCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
    }

    public function markRead(int $id): bool
    {
        return $this->db->prepare('UPDATE messages SET is_read = 1 WHERE id = :id')->execute(['id' => $id]);
    }

    /** Spam'e karşı basit oran sınırlama. */
    public static function throttled(): bool
    {
        $last = (int) ($_SESSION['_last_message_at'] ?? 0);

        return $last > 0 && (time() - $last) < self::THROTTLE_SECONDS;
    }

    public static function markSent(): void
    {
        $_SESSION['_last_message_at'] = time();
    }
}
