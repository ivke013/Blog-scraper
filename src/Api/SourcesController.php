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
        $config = $this->buildConfig($data);
        $configJson = json_encode($config);
        $workflowTemplateId = !empty($data['workflow_template_id']) ? (int) $data['workflow_template_id'] : null;
        
        $stmt = $this->db->prepare("
            INSERT INTO sources (name, base_url, category_url, parser_class, config, workflow_template_id)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['name'] ?? '',
            $data['base_url'] ?? '',
            $data['category_url'] ?? null,
            $parserClass,
            $configJson,
            $workflowTemplateId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $parserClass = $this->resolveParserClass($data['base_url'] ?? '', $data['parser_class'] ?? null);
        $config = $this->buildConfig($data, $id);
        $configJson = json_encode($config);
        $workflowTemplateId = !empty($data['workflow_template_id']) ? (int) $data['workflow_template_id'] : null;
        
        $stmt = $this->db->prepare("
            UPDATE sources SET
                name = ?,
                base_url = ?,
                category_url = ?,
                parser_class = ?,
                config = ?,
                workflow_template_id = ?
            WHERE id = ?
        ");
        return $stmt->execute([
            $data['name'] ?? '',
            $data['base_url'] ?? '',
            $data['category_url'] ?? null,
            $parserClass,
            $configJson,
            $workflowTemplateId,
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
        // Check if source has articles
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM job_articles WHERE source_id = ?");
        $stmt->execute([$id]);
        $articlesCount = (int) $stmt->fetchColumn();
        
        if ($articlesCount > 0) {
            throw new \RuntimeException("Ne možete obrisati source jer ima $articlesCount artikala. Prvo obrišite sve artikle.");
        }
        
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

    private function buildConfig(array $data, ?int $sourceId = null): array
    {
        $config = [];
        
        // Load existing config if updating
        if ($sourceId !== null) {
            $existing = $this->get($sourceId);
            if ($existing && !empty($existing['config'])) {
                $config = is_string($existing['config']) 
                    ? (json_decode($existing['config'], true) ?? [])
                    : $existing['config'];
            }
        } elseif (isset($data['config'])) {
            // Parse existing config if present in data
            if (is_string($data['config'])) {
                $config = json_decode($data['config'], true) ?? [];
            } elseif (is_array($data['config'])) {
                $config = $data['config'];
            }
        }

        // WP Database settings
        if (!empty($data['wp_db_host'])) {
            $config['wp_db'] = [
                'host' => $data['wp_db_host'],
                'dbname' => $data['wp_db_name'] ?? '',
                'username' => $data['wp_db_user'] ?? '',
                'password' => $data['wp_db_pass'] ?? '',
                'charset' => $data['wp_db_charset'] ?? 'utf8mb4',
            ];
        }

        // HTML tags
        if (isset($data['allowed_html_tags']) && $data['allowed_html_tags'] !== '') {
            $tags = array_map('trim', explode(',', $data['allowed_html_tags']));
            // Merge with defaults: h1,h2,h3,p,img,a,strong,em
            $defaults = ['h1', 'h2', 'h3', 'p', 'img', 'a', 'strong', 'em'];
            $allTags = array_unique(array_merge($defaults, array_filter($tags)));
            $config['allowed_html_tags'] = $allTags;
        } else {
            // If empty, use defaults
            $config['allowed_html_tags'] = ['h1', 'h2', 'h3', 'p', 'img', 'a', 'strong', 'em'];
        }
        if (isset($data['blocked_html_tags']) && $data['blocked_html_tags'] !== '') {
            // Support both comma-separated and newline-separated
            $input = str_replace(["\r\n", "\r"], "\n", $data['blocked_html_tags']);
            $lines = explode("\n", $input);
            $tags = array_filter(array_map('trim', $lines));
            $config['blocked_html_tags'] = $tags;
        }
        
        // Allowed attributes
        if (isset($data['allowed_attributes']) && $data['allowed_attributes'] !== '') {
            // Support both comma-separated and newline-separated
            $input = str_replace(["\r\n", "\r"], "\n", $data['allowed_attributes']);
            $lines = explode("\n", $input);
            $attrs = [];
            foreach ($lines as $line) {
                $lineAttrs = array_map('trim', explode(',', $line));
                $attrs = array_merge($attrs, $lineAttrs);
            }
            $config['allowed_attributes'] = array_filter($attrs);
        }

        // Scraping settings
        if (isset($data['scraping_timeout']) || isset($data['user_agent'])) {
            $config['scraping_settings'] = [
                'timeout' => (int) ($data['scraping_timeout'] ?? $config['scraping_settings']['timeout'] ?? 30),
                'user_agent' => $data['user_agent'] ?? $config['scraping_settings']['user_agent'] ?? '',
            ];
        }

        // AI prompt
        if (isset($data['ai_prompt'])) {
            $config['ai_prompt'] = trim($data['ai_prompt']);
        }

        // Keep existing AI model if present (not overwritten unless explicitly provided)

        return $config;
    }
}
