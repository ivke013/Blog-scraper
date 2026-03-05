<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use PDO;

class JobsController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function list(?int $limit = 50, ?int $sourceId = null, ?string $categoryName = null): array
    {
        $limit = (int) $limit;
        if ($limit < 1) {
            $limit = 50;
        }
        $sql = "
            SELECT j.*, 
                s.name as source_name,
                (SELECT COUNT(*) FROM job_articles a WHERE a.job_id = j.id) as articles_count
            FROM jobs j
            LEFT JOIN sources s ON j.source_id = s.id
            WHERE 1=1
        ";
        $params = [];
        if ($sourceId !== null && $sourceId > 0) {
            $sql .= " AND j.source_id = ?";
            $params[] = $sourceId;
        }
        if ($categoryName !== null && $categoryName !== '') {
            $sql .= " AND j.category_name = ?";
            $params[] = $categoryName;
        }
        $sql .= " ORDER BY j.created_at DESC LIMIT " . $limit;
        $stmt = $params ? $this->db->prepare($sql) : $this->db->query($sql);
        if ($params) {
            $stmt->execute($params);
        }
        return $stmt->fetchAll();
    }

    public function getCategoryNames(int $sourceId): array
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT category_name FROM jobs
            WHERE source_id = ? AND category_name IS NOT NULL AND category_name != ''
            ORDER BY category_name
        ");
        $stmt->execute([$sourceId]);
        return array_column($stmt->fetchAll(), 'category_name');
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT j.*, 
                s.name as source_name, 
                s.base_url,
                (SELECT COUNT(*) FROM job_articles a WHERE a.job_id = j.id) as articles_count
            FROM jobs j
            LEFT JOIN sources s ON j.source_id = s.id
            WHERE j.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $sourceId, string $categoryUrl, array $scanResult, ?string $categoryName = null): int
    {
        $paginationJson = isset($scanResult['pagination_info']) ? json_encode($scanResult['pagination_info']) : null;
        $stmt = $this->db->prepare("
            INSERT INTO jobs (source_id, status, category_url, category_name, articles_count, has_pagination, pagination_info)
            VALUES (?, 'scanned', ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $sourceId,
            $categoryUrl,
            $categoryName !== null && $categoryName !== '' ? $categoryName : null,
            $scanResult['articles_count'] ?? 0,
            !empty($scanResult['has_pagination']) ? 1 : 0,
            $paginationJson,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateStatus(int $id, string $status): bool
    {
        $stmt = $this->db->prepare("UPDATE jobs SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM jobs WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteAll(): int
    {
        return $this->db->exec("DELETE FROM jobs");
    }
}
