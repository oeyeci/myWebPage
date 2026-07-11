<?php
declare(strict_types=1);

namespace App\Model;

/**
 * Blog yazıları. İçerik ham HTML + LaTeX barındırır; frontend'de MathJax işler.
 */
final class Post extends BaseModel
{
    protected string $table = 'posts';
    protected array $sortable = ['id', 'title', 'published_at', 'views'];

    private const FILLABLE = [
        'title', 'slug', 'excerpt', 'content', 'featured_image',
        'status', 'published_at', 'updated_at',
    ];

    /** Yayınlanmış yazılar (ziyaretçi tarafı). */
    public function published(int $limit = 0, int $offset = 0): array
    {
        $sql = "SELECT * FROM posts
                 WHERE status = 'published' AND published_at <= NOW()
                 ORDER BY published_at DESC, id DESC";

        if ($limit > 0) {
            $sql .= ' LIMIT :lim OFFSET :off';
        }
        $stmt = $this->db->prepare($sql);

        if ($limit > 0) {
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function publishedCount(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM posts WHERE status = 'published' AND published_at <= NOW()"
        )->fetchColumn();
    }

    /** Ziyaretçi tarafı: yalnızca yayınlanmış bir yazıyı getirir. */
    public function findPublished(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM posts WHERE id = :id AND status = 'published' AND published_at <= NOW() LIMIT 1"
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public function incrementViews(int $id): void
    {
        $this->db->prepare('UPDATE posts SET views = views + 1 WHERE id = :id')->execute(['id' => $id]);
    }

    /** Detay sayfasındaki "önceki / sonraki" bağlantıları. */
    public function neighbours(array $post): array
    {
        $prev = $this->db->prepare(
            "SELECT id, title FROM posts
              WHERE status = 'published' AND published_at < :d
              ORDER BY published_at DESC LIMIT 1"
        );
        $prev->execute(['d' => $post['published_at']]);

        $next = $this->db->prepare(
            "SELECT id, title FROM posts
              WHERE status = 'published' AND published_at > :d AND published_at <= NOW()
              ORDER BY published_at ASC LIMIT 1"
        );
        $next->execute(['d' => $post['published_at']]);

        return ['prev' => $prev->fetch() ?: null, 'next' => $next->fetch() ?: null];
    }

    public function create(array $data): int
    {
        $data['slug']         = $this->uniqueSlug($data['slug'] ?? '', $data['title'] ?? '');
        $data['published_at'] = $this->resolvePublishedAt($data);

        return $this->insertRow($data, self::FILLABLE);
    }

    public function update(int $id, array $data): bool
    {
        $data['slug']         = $this->uniqueSlug($data['slug'] ?? '', $data['title'] ?? '', $id);
        $data['published_at'] = $this->resolvePublishedAt($data);
        $data['updated_at']   = date('Y-m-d H:i:s');

        return $this->updateRow($id, $data, self::FILLABLE);
    }

    /** Taslak yayına alınırken tarih boşsa "şimdi" atanır. */
    private function resolvePublishedAt(array $data): string
    {
        $value = trim((string) ($data['published_at'] ?? ''));
        if ($value === '') {
            return date('Y-m-d H:i:s');
        }
        // datetime-local girdisi:  2026-07-08T14:30
        $value = str_replace('T', ' ', $value);

        return strlen($value) === 16 ? $value . ':00' : $value;
    }

    /** Aynı slug'ı ikinci kez kullandırmaz:  "baslik", "baslik-2", "baslik-3" … */
    private function uniqueSlug(string $slug, string $title, ?int $ignoreId = null): string
    {
        $base = slugify($slug !== '' ? $slug : $title);
        $slug = $base;
        $i    = 2;

        $stmt = $this->db->prepare('SELECT 1 FROM posts WHERE slug = :s AND id <> :id LIMIT 1');

        while (true) {
            $stmt->execute(['s' => $slug, 'id' => $ignoreId ?? 0]);
            if (!$stmt->fetchColumn()) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
