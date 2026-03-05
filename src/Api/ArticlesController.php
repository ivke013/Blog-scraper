<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use PDO;

class ArticlesController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }

    public function listByJob(int $jobId): array
    {
        $stmt = $this->db->prepare("
            SELECT a.*
            FROM job_articles a
            WHERE a.job_id = ?
            ORDER BY a.sort_order, a.id
        ");
        $stmt->execute([$jobId]);
        return array_map([$this, 'addArticleStatus'], $stmt->fetchAll());
    }

    public function listBySource(int $sourceId, ?string $categoryName = null): array
    {
        $sql = "
            SELECT a.*, j.category_name as job_category_name, j.id as job_id
            FROM job_articles a
            INNER JOIN jobs j ON a.job_id = j.id
            WHERE a.source_id = ?
        ";
        $params = [$sourceId];
        if ($categoryName !== null && $categoryName !== '') {
            $sql .= " AND j.category_name = ?";
            $params[] = $categoryName;
        }
        $sql .= " ORDER BY j.created_at DESC, a.sort_order, a.id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'addArticleStatus'], $stmt->fetchAll());
    }

    private function addArticleStatus(array $row): array
    {
        $row['status'] = $this->deriveStatus($row);
        return $row;
    }

    private function deriveStatus(array $row): string
    {
        if (!empty($row['wp_post_id'])) {
            return 'poslato';
        }
        if (!empty($row['article_status']) && $row['article_status'] === 'seo_ready') {
            return 'seo_ready';
        }
        if (!empty($row['processed_content'])) {
            return 'spremno_za_slanje';
        }
        return 'ceka_generisanje';
    }

    public function get(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT a.*, s.name as source_name, s.base_url, s.parser_class, s.config
            FROM job_articles a
            LEFT JOIN sources s ON a.source_id = s.id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->addArticleStatus($row) : null;
    }

    public function updateProcessed(int $id, string $content): bool
    {
        $stmt = $this->db->prepare("UPDATE job_articles SET processed_content = ? WHERE id = ?");
        return $stmt->execute([$content, $id]);
    }

    public function updateRawHtml(int $id, string $html): bool
    {
        $stmt = $this->db->prepare("UPDATE job_articles SET raw_html = ? WHERE id = ?");
        return $stmt->execute([$html, $id]);
    }

    /**
     * Ažurira SEO polja i finalni HTML nakon Generate (status = seo_ready).
     * $data: final_html, meta_title, meta_description, slug, image_seo (array), excerpt
     */
    public function updateSeo(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE job_articles SET
                processed_content = COALESCE(?, processed_content),
                meta_title = ?,
                meta_description = ?,
                slug = ?,
                image_seo = ?,
                excerpt = COALESCE(?, excerpt),
                article_status = 'seo_ready'
            WHERE id = ?
        ");
        $imageSeoJson = isset($data['image_seo']) && is_array($data['image_seo'])
            ? json_encode($data['image_seo'], JSON_UNESCAPED_UNICODE) : null;
        return $stmt->execute([
            $data['final_html'] ?? null,
            $data['meta_title'] ?? null,
            $data['meta_description'] ?? null,
            $data['slug'] ?? null,
            $imageSeoJson,
            $data['excerpt'] ?? null,
            $id,
        ]);
    }

    /** Ažurira processed_content i SEO meta (bez menjanja article_status). */
    public function updateArticleSeo(int $id, string $content, ?string $metaTitle, ?string $metaDescription, ?string $slug, ?string $excerpt, $imageSeo): bool
    {
        $imageSeoJson = is_array($imageSeo) ? json_encode($imageSeo, JSON_UNESCAPED_UNICODE) : (is_string($imageSeo) ? $imageSeo : null);
        $stmt = $this->db->prepare("
            UPDATE job_articles SET processed_content = ?, meta_title = ?, meta_description = ?, slug = ?, excerpt = ?, image_seo = ? WHERE id = ?
        ");
        return $stmt->execute([$content, $metaTitle, $metaDescription, $slug, $excerpt, $imageSeoJson, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM job_articles WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteByJob(int $jobId): int
    {
        $stmt = $this->db->prepare("DELETE FROM job_articles WHERE job_id = ?");
        $stmt->execute([$jobId]);
        return $stmt->rowCount();
    }

    public function fetchFullContent(int $id): array
    {
        $article = $this->get($id);
        if (!$article) {
            throw new \RuntimeException('Article not found');
        }

        $source = [
            'base_url' => $article['base_url'] ?? 'https://zdravlje-info.rs',
            'parser_class' => $article['parser_class'] ?? 'ZdravljeInfoParser',
            'config' => $article['config'] ?? null,
        ];
        $scanController = new ScanController();
        $parser = $scanController->createParser($source);
        if (!method_exists($parser, 'fetchArticleContent')) {
            throw new \RuntimeException('Full content fetch not supported for this parser');
        }

        $data = $parser->fetchArticleContent($article['url']);

        // Update job_articles with raw content
        $stmt = LocalDb::getConnection()->prepare("
            UPDATE job_articles SET raw_html = ?, raw_text = ?, title = COALESCE(?, title) WHERE id = ?
        ");
        $stmt->execute([$data['raw_html'] ?? null, $data['raw_text'] ?? null, $data['title'] ?? null, $id]);

        return array_merge($article, $data);
    }
}
