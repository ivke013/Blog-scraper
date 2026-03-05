<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use PDO;

class SourcesController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function list(?string $statusFilter = null): array
    {
        $stmt = $this->db->query("
            SELECT s.*,
                (SELECT COUNT(*) FROM jobs j WHERE j.source_id = s.id) AS jobs_count,
                (SELECT COUNT(*) FROM job_articles a WHERE a.source_id = s.id) AS articles_count,
                (SELECT MAX(j.created_at) FROM jobs j WHERE j.source_id = s.id) AS last_scan_at,
                (SELECT j.status FROM jobs j WHERE j.source_id = s.id ORDER BY j.created_at DESC LIMIT 1) AS last_job_status
            FROM sources s
            ORDER BY s.name
        ");
        $list = $stmt->fetchAll();
        if ($statusFilter !== null && $statusFilter !== '') {
            if ($statusFilter === 'none' || $statusFilter === 'nije_skeniran') {
                $list = array_filter($list, fn($s) => empty($s['jobs_count']) || (int) $s['jobs_count'] === 0);
            } else {
                $list = array_filter($list, fn($s) => isset($s['last_job_status']) && $s['last_job_status'] === $statusFilter);
            }
        }
        return array_values($list);
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM sources WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $parserClass = $this->resolveParserClass($data['base_url'] ?? '', $data['parser_class'] ?? null);
        $configJson = isset($data['config']) ? (is_string($data['config']) ? $data['config'] : json_encode($data['config'])) : null;
        $stmt = $this->db->prepare("
            INSERT INTO sources (name, base_url, category_url, parser_class, config)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'] ?? '',
            $data['base_url'] ?? '',
            $data['category_url'] ?? null,
            $parserClass,
            $configJson,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $parserClass = $this->resolveParserClass($data['base_url'] ?? '', $data['parser_class'] ?? null);
        $configJson = isset($data['config']) ? (is_string($data['config']) ? $data['config'] : json_encode($data['config'])) : null;
        $stmt = $this->db->prepare("
            UPDATE sources SET
                name = ?,
                base_url = ?,
                category_url = ?,
                parser_class = ?,
                config = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['name'] ?? '',
            $data['base_url'] ?? '',
            $data['category_url'] ?? null,
            $parserClass,
            $configJson,
            $id,
        ]);
    }

    /** Resolve parser class from base_url (sources = sites we scrape from) */
    private function resolveParserClass(string $baseUrl, ?string $existing): string
    {
        $host = parse_url(trim($baseUrl), PHP_URL_HOST) ?? '';
        if (stripos($host, 'lekarinfo.com') !== false) {
            return 'LekarInfoParser';
        }
        if (stripos($host, 'zdravlje-info.rs') !== false) {
            return 'ZdravljeInfoParser';
        }
        return $existing ?: 'LekarInfoParser';
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM sources WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public static function getAvailableParsers(): array
    {
        return [
            'ZdravljeInfoParser' => 'Zdravlje Info (zdravlje-info.rs)',
            'LekarInfoParser' => 'Lekar Info (lekarinfo.com)',
        ];
    }
}
