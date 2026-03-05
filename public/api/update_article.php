<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$articleId = (int) ($input['article_id'] ?? 0);
$content = $input['content'] ?? $input['processed_content'] ?? '';
$rawHtml = $input['raw_html'] ?? '';

if (!$articleId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing article_id']);
    exit;
}

try {
    $controller = new \BlogScraper\Api\ArticlesController();
    if (array_key_exists('raw_html', $input)) {
        $controller->updateRawHtml($articleId, (string) $rawHtml);
    }
    $hasMeta = array_key_exists('meta_title', $input) || array_key_exists('meta_description', $input)
        || array_key_exists('slug', $input) || array_key_exists('excerpt', $input) || array_key_exists('image_seo', $input);
    if (array_key_exists('content', $input) || array_key_exists('processed_content', $input)) {
        if ($hasMeta) {
            $img = $input['image_seo'] ?? null;
            $controller->updateArticleSeo(
                $articleId,
                (string) $content,
                $input['meta_title'] ?? null,
                $input['meta_description'] ?? null,
                $input['slug'] ?? null,
                $input['excerpt'] ?? null,
                $img
            );
        } else {
            $controller->updateProcessed($articleId, (string) $content);
        }
    }
    echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
