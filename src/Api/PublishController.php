<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use BlogScraper\Db\WpDb;
use PDO;

class PublishController
{
    private PDO $localDb;
    private PDO $wpDb;

    public function __construct()
    {
        $this->localDb = LocalDb::getConnection();
        $this->wpDb = WpDb::getConnection();
    }

    public function publishArticle(int $articleId): array
    {
        $stmt = $this->localDb->prepare("
            SELECT a.*, s.config as source_config FROM job_articles a
            LEFT JOIN sources s ON s.id = a.source_id
            WHERE a.id = ?
        ");
        $stmt->execute([$articleId]);
        $article = $stmt->fetch();
        if (!$article) {
            throw new \RuntimeException('Article not found');
        }
        if (empty($article['processed_content'])) {
            throw new \RuntimeException('Article has no processed content - process first');
        }

        // Get source config for WP DB connection
        $sourceConfig = null;
        if (!empty($article['source_config'])) {
            $sourceConfig = is_string($article['source_config']) 
                ? json_decode($article['source_config'], true) 
                : $article['source_config'];
            if (!empty($sourceConfig['wp_db'])) {
                $sourceConfig['id'] = $article['source_id'] ?? null;
            }
        }
        $wpDb = $sourceConfig ? WpDb::getConnection($sourceConfig) : $this->wpDb;

        $title = $article['title'] ?? 'Untitled';
        $content = $article['processed_content'];
        $excerpt = $article['excerpt'] ?? '';
        $slug = $this->generateSlug($title);
        $now = date('Y-m-d H:i:s');
        $guid = 'https://zdravlje-info.rs/?p='; // Will be updated after insert

        $stmt = $wpDb->prepare("
            INSERT INTO wp_posts (
                post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt,
                post_status, comment_status, ping_status, post_password, post_name,
                to_ping, pinged, post_modified, post_modified_gmt, post_content_filtered,
                post_parent, guid, menu_order, post_type, post_mime_type, comment_count
            ) VALUES (
                1, ?, ?, ?, ?, ?,
                'draft', 'open', 'open', '', ?,
                '', '', ?, ?, '',
                0, '', 0, 'post', '', 0
            )
        ");
        $stmt->execute([
            $now,
            $now,
            $content,
            $title,
            $excerpt,
            $slug,
            $now,
            $now,
        ]);

        $wpPostId = (int) $wpDb->lastInsertId();

        $stmt = $wpDb->prepare("UPDATE wp_posts SET guid = ? WHERE ID = ?");
        $stmt->execute([$guid . $wpPostId, $wpPostId]);

        $stmt = $this->localDb->prepare("UPDATE job_articles SET wp_post_id = ? WHERE id = ?");
        $stmt->execute([$wpPostId, $articleId]);

        return ['wp_post_id' => $wpPostId, 'success' => true];
    }

    public function publishJob(int $jobId): array
    {
        $stmt = $this->localDb->prepare("
            SELECT id FROM job_articles WHERE job_id = ? AND processed_content IS NOT NULL AND processed_content != ''
        ");
        $stmt->execute([$jobId]);
        $articles = $stmt->fetchAll();
        $results = [];
        foreach ($articles as $a) {
            try {
                $r = $this->publishArticle((int) $a['id']);
                $results[] = ['article_id' => $a['id'], 'wp_post_id' => $r['wp_post_id']];
            } catch (\Throwable $e) {
                $results[] = ['article_id' => $a['id'], 'error' => $e->getMessage()];
            }
        }
        return ['results' => $results];
    }

    private function generateSlug(string $title): string
    {
        $slug = preg_replace('/[^a-z0-9]+/iu', '-', $title);
        $slug = trim($slug, '-');
        $slug = mb_strtolower($slug);
        return $slug ?: 'post-' . time();
    }
}
