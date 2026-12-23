<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Bootstrap;
use App\Core\Sanitizer;
use App\Core\Uploader;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Manages Blog Categories, Posts, Featured Images, SEO Metadata, Safe HTML & Sitemap Entries.
 */
final class BlogService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    public function tablesExist(): bool
    {
        try {
            return (int) $this->pdo->query(
                "SELECT COUNT(*) FROM `information_schema`.`TABLES`
                 WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'blogs'"
            )->fetchColumn() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function categories(bool $activeOnly = true): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $where = $activeOnly ? "WHERE `is_active` = 1" : "";
        return $this->pdo->query(
            "SELECT * FROM `blog_categories` {$where} ORDER BY `sort_order` ASC, `name` ASC"
        )->fetchAll() ?: [];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function publicPosts(array $filters = [], int $page = 1, int $perPage = 9): array
    {
        if (!$this->tablesExist()) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
        }

        $where = ["(b.`status` = 'published' OR (b.`status` = 'scheduled' AND b.`published_at` <= NOW()))"];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(b.`title` LIKE :q1 OR b.`excerpt` LIKE :q2 OR b.`tags_csv` LIKE :q3)";
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $catSlug = trim((string) ($filters['category'] ?? ''));
        if ($catSlug !== '') {
            $where[] = "c.`slug` = :cslug";
            $params[':cslug'] = $catSlug;
        }

        $tag = trim((string) ($filters['tag'] ?? ''));
        if ($tag !== '') {
            $where[] = "b.`tags_csv` LIKE :tag";
            $params[':tag'] = '%' . $tag . '%';
        }

        $whereSql = implode(' AND ', $where);
        $cntStmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM `blogs` b LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id` WHERE {$whereSql}"
        );
        $cntStmt->execute($params);
        $total = (int) $cntStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.`name` AS `category_name`, c.`slug` AS `category_slug`
             FROM `blogs` b
             LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id`
             WHERE {$whereSql}
             ORDER BY b.`is_featured` DESC, COALESCE(b.`published_at`, b.`created_at`) DESC, b.`id` DESC
             LIMIT " . (int) $perPage . " OFFSET " . (int) $offset
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function featuredPosts(int $limit = 3): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.`name` AS `category_name`, c.`slug` AS `category_slug`
             FROM `blogs` b
             LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id`
             WHERE (b.`status` = 'published' OR (b.`status` = 'scheduled' AND b.`published_at` <= NOW()))
               AND b.`is_featured` = 1
             ORDER BY COALESCE(b.`published_at`, b.`created_at`) DESC
             LIMIT " . max(1, min(6, $limit))
        );
        $stmt->execute();
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findPublicBySlug(string $slug, bool $incrementViews = true): ?array
    {
        if (!$this->tablesExist()) {
            return null;
        }
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            return null;
        }
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.`name` AS `category_name`, c.`slug` AS `category_slug`
             FROM `blogs` b
             LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id`
             WHERE b.`slug` = :slug
               AND (b.`status` = 'published' OR (b.`status` = 'scheduled' AND b.`published_at` <= NOW()))
             LIMIT 1"
        );
        $stmt->execute([':slug' => $cleanSlug]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if ($incrementViews) {
            $this->pdo->prepare("UPDATE `blogs` SET `views_count` = `views_count` + 1 WHERE `id` = :id")
                ->execute([':id' => (int) $row['id']]);
        }
        $row['content_html'] = HtmlSanitizerService::sanitize((string) ($row['content_html'] ?? ''));
        return $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function relatedPosts(int $postId, ?int $categoryId, int $limit = 3): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $sql = "SELECT b.*, c.`name` AS `category_name`, c.`slug` AS `category_slug`
                FROM `blogs` b
                LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id`
                WHERE b.`id` <> :id
                  AND (b.`status` = 'published' OR (b.`status` = 'scheduled' AND b.`published_at` <= NOW()))";
        $params = [':id' => $postId];
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= " ORDER BY (b.`category_id` = :cid) DESC, COALESCE(b.`published_at`, b.`created_at`) DESC";
            $params[':cid'] = $categoryId;
        } else {
            $sql .= " ORDER BY COALESCE(b.`published_at`, b.`created_at`) DESC";
        }
        $sql .= " LIMIT " . max(1, min(6, $limit));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function adminList(array $filters = []): array
    {
        if (!$this->tablesExist()) {
            return [];
        }
        $where = [];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(b.`title` LIKE :q1 OR b.`slug` LIKE :q2 OR b.`author_name` LIKE :q3)";
            $params[':q1'] = '%' . $q . '%';
            $params[':q2'] = '%' . $q . '%';
            $params[':q3'] = '%' . $q . '%';
        }
        $st = trim((string) ($filters['status'] ?? ''));
        if (in_array($st, ['draft', 'published', 'scheduled', 'archived'], true)) {
            $where[] = "b.`status` = :st";
            $params[':st'] = $st;
        }
        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare(
            "SELECT b.*, c.`name` AS `category_name`
             FROM `blogs` b
             LEFT JOIN `blog_categories` c ON c.`id` = b.`category_id`
             {$whereSql}
             ORDER BY b.`updated_at` DESC, b.`id` DESC
             LIMIT 100"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if (!$this->tablesExist()) {
            return null;
        }
        $stmt = $this->pdo->prepare("SELECT * FROM `blogs` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $imageFile
     */
    public function savePost(
        int $actorId,
        ?int $id,
        array $input,
        ?array $imageFile = null,
        ?string $uploadsBaseDir = null,
        ?string $ip = null,
        bool $requireHttpUpload = true
    ): int {
        $existing = $id !== null && $id > 0 ? $this->findById($id) : null;
        if ($id !== null && $id > 0 && !$existing) {
            throw new RuntimeException('Blog post not found.');
        }

        $title = Sanitizer::cleanText((string) ($input['title'] ?? ''), 220);
        if (mb_strlen($title) < 3) {
            throw new RuntimeException('Blog title must be at least 3 characters.');
        }

        $rawSlug = trim((string) ($input['slug'] ?? ''));
        $slug = Sanitizer::slugify($rawSlug !== '' ? $rawSlug : $title);
        $dupStmt = $this->pdo->prepare("SELECT `id` FROM `blogs` WHERE `slug` = :s AND `id` <> :eid LIMIT 1");
        $dupStmt->execute([':s' => $slug, ':eid' => (int) ($existing['id'] ?? 0)]);
        if ($dupStmt->fetchColumn()) {
            throw new RuntimeException('A blog post with this slug already exists.');
        }

        $status = (string) ($input['status'] ?? 'draft');
        if (!in_array($status, ['draft', 'published', 'scheduled', 'archived'], true)) {
            $status = 'draft';
        }

        $catId = !empty($input['category_id']) ? (int) $input['category_id'] : null;
        if ($catId !== null) {
            $cChk = $this->pdo->prepare("SELECT `id` FROM `blog_categories` WHERE `id` = :cid LIMIT 1");
            $cChk->execute([':cid' => $catId]);
            if (!$cChk->fetchColumn()) {
                $catId = null;
            }
        }

        $excerpt = Sanitizer::cleanText((string) ($input['excerpt'] ?? ''), 500);
        $contentHtml = HtmlSanitizerService::sanitize((string) ($input['content_html'] ?? ''));
        if ($contentHtml === '') {
            throw new RuntimeException('Blog content cannot be empty.');
        }
        $tagsCsv = Sanitizer::cleanText((string) ($input['tags_csv'] ?? ''), 255);
        $imageAlt = Sanitizer::cleanText((string) ($input['image_alt'] ?? ''), 200);
        $authorName = Sanitizer::cleanText((string) ($input['author_name'] ?? 'COLLABZA Editorial Team'), 120) ?: 'COLLABZA Editorial Team';
        $seoTitle = Sanitizer::cleanText((string) ($input['seo_title'] ?? ''), 220);
        $seoDesc = Sanitizer::cleanText((string) ($input['seo_description'] ?? ''), 320);
        $rawCanonical = trim((string) ($input['canonical_url'] ?? ''));
        $canonicalUrl = null;
        if ($rawCanonical !== '') {
            $canonicalUrl = Sanitizer::safeUrl($rawCanonical);
            if ($canonicalUrl === null) {
                throw new RuntimeException('Canonical URL must be a valid http/https address.');
            }
        }

        $isFeatured = ((string) ($input['is_featured'] ?? '0')) === '1' ? 1 : 0;

        $pubRaw = trim((string) ($input['published_at'] ?? ''));
        $publishedAt = null;
        if ($pubRaw !== '') {
            $ts = strtotime($pubRaw);
            if ($ts === false) {
                throw new RuntimeException('Invalid publication date/time.');
            }
            $publishedAt = date('Y-m-d H:i:s', $ts);
        } elseif ($status === 'published') {
            $publishedAt = !empty($existing['published_at']) ? (string) $existing['published_at'] : date('Y-m-d H:i:s');
        } elseif ($status === 'scheduled') {
            throw new RuntimeException('Scheduled blog posts require a publication date & time.');
        }

        $featuredImage = $existing['featured_image'] ?? null;
        if ($imageFile !== null && (int) ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $secCfg = Bootstrap::config('security')['uploads'] ?? [];
            $baseDir = $uploadsBaseDir ?: (dirname(__DIR__, 2) . '/public/uploads');
            $up = Uploader::storeImage(
                $imageFile,
                $baseDir,
                'blogs',
                (int) ($secCfg['max_image_bytes'] ?? 5 * 1024 * 1024),
                $secCfg['allowed_image_mimes'] ?? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                $requireHttpUpload
            );
            if (!$up['ok']) {
                throw new RuntimeException((string) ($up['error'] ?? 'Featured image upload failed.'));
            }
            if (!empty($featuredImage)) {
                Uploader::deletePublicImage((string) $featuredImage, $baseDir);
            }
            $featuredImage = (string) $up['path'];
        }

        if ($existing) {
            $postId = (int) $existing['id'];
            $stmt = $this->pdo->prepare(
                "UPDATE `blogs`
                 SET `category_id` = :cid, `title` = :title, `slug` = :slug, `excerpt` = :exc,
                     `content_html` = :html, `tags_csv` = :tags, `featured_image` = :img, `image_alt` = :ialt,
                     `author_name` = :auth, `seo_title` = :stitle, `seo_description` = :sdesc,
                     `canonical_url` = :canon, `is_featured` = :feat, `status` = :st, `published_at` = :pat
                 WHERE `id` = :id"
            );
            $stmt->execute([
                ':cid' => $catId,
                ':title' => $title,
                ':slug' => $slug,
                ':exc' => $excerpt !== '' ? $excerpt : null,
                ':html' => $contentHtml,
                ':tags' => $tagsCsv !== '' ? $tagsCsv : null,
                ':img' => $featuredImage,
                ':ialt' => $imageAlt !== '' ? $imageAlt : null,
                ':auth' => $authorName,
                ':stitle' => $seoTitle !== '' ? $seoTitle : null,
                ':sdesc' => $seoDesc !== '' ? $seoDesc : null,
                ':canon' => $canonicalUrl,
                ':feat' => $isFeatured,
                ':st' => $status,
                ':pat' => $publishedAt,
                ':id' => $postId,
            ]);
            $this->logs->record($actorId, 'blog.updated', 'blog', $postId, [
                'slug' => $slug,
                'status' => $status,
            ], $ip, 'blogs', 'Updated blog post');
            return $postId;
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO `blogs`
             (`category_id`, `title`, `slug`, `excerpt`, `content_html`, `tags_csv`, `featured_image`,
              `image_alt`, `author_name`, `author_user_id`, `seo_title`, `seo_description`, `canonical_url`,
              `is_featured`, `status`, `published_at`)
             VALUES
             (:cid, :title, :slug, :exc, :html, :tags, :img,
              :ialt, :auth, :auid, :stitle, :sdesc, :canon,
              :feat, :st, :pat)"
        );
        $stmt->execute([
            ':cid' => $catId,
            ':title' => $title,
            ':slug' => $slug,
            ':exc' => $excerpt !== '' ? $excerpt : null,
            ':html' => $contentHtml,
            ':tags' => $tagsCsv !== '' ? $tagsCsv : null,
            ':img' => $featuredImage,
            ':ialt' => $imageAlt !== '' ? $imageAlt : null,
            ':auth' => $authorName,
            ':auid' => $actorId,
            ':stitle' => $seoTitle !== '' ? $seoTitle : null,
            ':sdesc' => $seoDesc !== '' ? $seoDesc : null,
            ':canon' => $canonicalUrl,
            ':feat' => $isFeatured,
            ':st' => $status,
            ':pat' => $publishedAt,
        ]);
        $postId = (int) $this->pdo->lastInsertId();
        $this->logs->record($actorId, 'blog.created', 'blog', $postId, [
            'slug' => $slug,
            'status' => $status,
        ], $ip, 'blogs', 'Created blog post');
        return $postId;
    }

    public function setStatus(int $actorId, int $id, string $newStatus, ?string $ip = null): void
    {
        if (!in_array($newStatus, ['draft', 'published', 'archived'], true)) {
            throw new RuntimeException('Invalid blog status transition.');
        }
        $existing = $this->findById($id);
        if (!$existing) {
            throw new RuntimeException('Blog post not found.');
        }
        $pubAt = $newStatus === 'published'
            ? (!empty($existing['published_at']) ? (string) $existing['published_at'] : date('Y-m-d H:i:s'))
            : $existing['published_at'];

        $this->pdo->prepare("UPDATE `blogs` SET `status` = :st, `published_at` = :pat WHERE `id` = :id")
            ->execute([':st' => $newStatus, ':pat' => $pubAt, ':id' => $id]);

        $this->logs->record($actorId, 'blog.status_changed', 'blog', $id, [
            'previous' => $existing['status'],
            'new' => $newStatus,
        ], $ip, 'blogs', 'Updated blog status');
    }

    public function deletePost(int $actorId, int $id, ?string $uploadsBaseDir = null, ?string $ip = null): void
    {
        $existing = $this->findById($id);
        if (!$existing) {
            throw new RuntimeException('Blog post not found.');
        }
        $this->pdo->prepare("DELETE FROM `blogs` WHERE `id` = :id")->execute([':id' => $id]);
        if (!empty($existing['featured_image'])) {
            $baseDir = $uploadsBaseDir ?: (dirname(__DIR__, 2) . '/public/uploads');
            Uploader::deletePublicImage((string) $existing['featured_image'], $baseDir);
        }
        $this->logs->record($actorId, 'blog.deleted', 'blog', $id, [
            'slug' => $existing['slug'],
            'title' => $existing['title'],
        ], $ip, 'blogs', 'Deleted blog post');
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string}>
     */
    public function sitemapEntries(string $baseUrl): array
    {
        $base = rtrim($baseUrl, '/');
        $entries = [
            ['loc' => $base . '/', 'lastmod' => null],
            ['loc' => $base . '/creators', 'lastmod' => null],
            ['loc' => $base . '/requirements', 'lastmod' => null],
            ['loc' => $base . '/cities', 'lastmod' => null],
            ['loc' => $base . '/pricing', 'lastmod' => null],
            ['loc' => $base . '/how-it-works', 'lastmod' => null],
            ['loc' => $base . '/terms', 'lastmod' => null],
            ['loc' => $base . '/privacy', 'lastmod' => null],
            ['loc' => $base . '/cookie-policy', 'lastmod' => null],
            ['loc' => $base . '/blog', 'lastmod' => null],
            ['loc' => $base . '/contact', 'lastmod' => null],
            ['loc' => $base . '/support', 'lastmod' => null],
        ];
        try {
            $briefStmt = $this->pdo->query(
                "SELECT r.`slug`, r.`updated_at`
                 FROM `requirements` r
                 INNER JOIN `users` u ON u.`id` = r.`brand_id` AND u.`status` = 'active'
                 WHERE r.`status` IN ('open', 'in_progress') AND r.`slug` <> ''
                 ORDER BY COALESCE(r.`published_at`, r.`created_at`) DESC
                 LIMIT 500"
            );
            foreach ($briefStmt ? ($briefStmt->fetchAll() ?: []) : [] as $br) {
                $entries[] = [
                    'loc' => $base . '/briefs/' . rawurlencode((string) $br['slug']),
                    'lastmod' => date('Y-m-d', strtotime((string) $br['updated_at']) ?: time()),
                ];
            }
        } catch (Throwable) {
        }
        if (!$this->tablesExist()) {
            return $entries;
        }
        $rows = $this->pdo->query(
            "SELECT `slug`, `updated_at` FROM `blogs`
             WHERE (`status` = 'published' OR (`status` = 'scheduled' AND `published_at` <= NOW()))
             ORDER BY COALESCE(`published_at`, `created_at`) DESC LIMIT 500"
        )->fetchAll() ?: [];
        foreach ($rows as $r) {
            $entries[] = [
                'loc' => $base . '/blog/' . rawurlencode((string) $r['slug']),
                'lastmod' => date('Y-m-d', strtotime((string) $r['updated_at']) ?: time()),
            ];
        }
        return $entries;
    }
}
