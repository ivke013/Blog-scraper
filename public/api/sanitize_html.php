<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$html = isset($input['html']) ? (string) $input['html'] : '';
$articleId = isset($input['article_id']) ? (int) $input['article_id'] : null;

$config = [];
if ($articleId) {
    try {
        $articlesController = new \BlogScraper\Api\ArticlesController();
        $article = $articlesController->get($articleId);
        if ($article && !empty($article['source_id'])) {
            $sourcesController = new \BlogScraper\Api\SourcesController();
            $source = $sourcesController->get($article['source_id']);
            if ($source && !empty($source['config'])) {
                $config = is_string($source['config']) 
                    ? (json_decode($source['config'], true) ?? [])
                    : $source['config'];
            }
        }
    } catch (\Exception $e) {
        // Use default config if error
    }
}

$cleaned = \BlogScraper\HtmlSanitizer::sanitize($html, $config);
echo json_encode(['html' => $cleaned], JSON_UNESCAPED_UNICODE);
