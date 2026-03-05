<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$html = $input['html'] ?? $input['content'] ?? '';
$sourceId = (int) ($input['source_id'] ?? 0);
$articleId = (int) ($input['article_id'] ?? 0);

if (empty($html)) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing html/content']);
    exit;
}

try {
    $config = [];
    if ($sourceId) {
        $source = (new \BlogScraper\Api\SourcesController())->get($sourceId);
        if ($source && !empty($source['config'])) {
            $config = is_string($source['config']) ? json_decode($source['config'], true) : $source['config'];
        }
    } elseif ($articleId) {
        $article = (new \BlogScraper\Api\ArticlesController())->get($articleId);
        if ($article && !empty($article['config'])) {
            $config = is_string($article['config']) ? json_decode($article['config'], true) : $article['config'];
        }
    }

    $controller = new \BlogScraper\Api\ProcessController();
    $result = $controller->generate($html, $config ?? []);
    echo json_encode(['content' => $result], JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
