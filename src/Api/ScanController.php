<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use BlogScraper\Parsers\LekarInfoParser;
use BlogScraper\Parsers\ZdravljeInfoParser;
use PDO;

class ScanController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function scan(int $sourceId, string $categoryUrl, ?string $categoryName = null): array
    {
        $source = (new SourcesController())->get($sourceId);
        if (!$source) {
            throw new \RuntimeException('Source not found');
        }

        $parser = $this->createParser($source);
        $scanResult = $parser->scanCategory($categoryUrl);

        $jobsController = new JobsController();
        $jobId = $jobsController->create($sourceId, $categoryUrl, $scanResult, $categoryName);

        $newCount = 0;
        $articleIds = [];
        foreach ($scanResult['articles'] ?? [] as $i => $article) {
            $url = $article['url'] ?? '';
            if (empty($url)) {
                continue;
            }

            // Record URL as seen (for future duplicate avoidance)
            $stmt = $this->db->prepare("INSERT IGNORE INTO scraped_urls (source_id, url) VALUES (?, ?)");
            $stmt->execute([$sourceId, $url]);
            if ($stmt->rowCount() > 0) {
                $newCount++;
            }

            // Always add to this job so the job shows all found articles
            $stmt = $this->db->prepare("
                INSERT INTO job_articles (job_id, source_id, url, title, excerpt, sort_order)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $jobId,
                $sourceId,
                $url,
                $article['title'] ?? null,
                $article['excerpt'] ?? null,
                $i,
            ]);
            
            // Dodaj article ID u listu
            $articleIds[] = (int) $this->db->lastInsertId();
        }

        return [
            'job_id' => $jobId,
            'articles_count' => $scanResult['articles_count'] ?? 0,
            'new_articles' => $newCount,
            'has_pagination' => !empty($scanResult['has_pagination']),
            'articles' => $scanResult['articles'] ?? [],
            'article_ids' => $articleIds,
        ];
    }

    public function createParser(array $source)
    {
        $config = !empty($source['config']) ? (is_string($source['config']) ? json_decode($source['config'], true) : $source['config']) : [];
        $baseUrl = trim($source['base_url'] ?? '');
        $host = parse_url($baseUrl, PHP_URL_HOST) ?? '';

        // Auto-select parser by domain (sources = sites we scrape FROM)
        if (stripos($host, 'lekarinfo.com') !== false) {
            return new LekarInfoParser($baseUrl, $config);
        }
        if (stripos($host, 'zdravlje-info.rs') !== false) {
            return new ZdravljeInfoParser($baseUrl, $config);
        }

        $class = $source['parser_class'] ?? 'LekarInfoParser';
        if ($class === 'ZdravljeInfoParser') {
            return new ZdravljeInfoParser($baseUrl, $config);
        }
        if ($class === 'LekarInfoParser') {
            return new LekarInfoParser($baseUrl, $config);
        }

        throw new \RuntimeException("Unknown parser: $class");
    }

    /** Preporuka naziva kategorije iz URL-a (npr. /ortopedija/ -> Ortopedija). */
    public function suggestCategoryFromUrl(string $categoryUrl): string
    {
        $path = parse_url(trim($categoryUrl), PHP_URL_PATH);
        if ($path === null || $path === '') {
            return '';
        }
        $segments = array_filter(explode('/', trim($path, '/')));
        $slug = (string) end($segments);
        if ($slug === '') {
            return '';
        }
        $slug = str_replace(['-', '_'], ' ', $slug);
        return ucwords(mb_strtolower($slug, 'UTF-8'));
    }

    /** Da li source već ima job sa ovim category_name (da izbegnemo duplikate). */
    public function categoryExistsForSource(int $sourceId, string $categoryName): bool
    {
        $categoryName = trim($categoryName);
        if ($categoryName === '') {
            return false;
        }
        $stmt = $this->db->prepare("SELECT 1 FROM jobs WHERE source_id = ? AND category_name = ? LIMIT 1");
        $stmt->execute([$sourceId, $categoryName]);
        return $stmt->fetchColumn() !== false;
    }
}
