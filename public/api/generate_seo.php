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
$html = $input['html'] ?? $input['cleaned_html'] ?? '';
$title = trim((string) ($input['title'] ?? ''));
$model = !empty($input['model']) ? trim((string) $input['model']) : null;

if (!$articleId) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing article_id']);
    exit;
}
if ($html === '' || (is_string($html) && trim($html) === '')) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing html/cleaned_html']);
    exit;
}

try {
    $articlesController = new \BlogScraper\Api\ArticlesController();
    $article = $articlesController->get($articleId);
    if (!$article) {
        http_response_code(404);
        echo json_encode(['error' => 'Article not found']);
        exit;
    }
    if ($title === '' && !empty($article['title'])) {
        $title = $article['title'];
    }
    if ($title === '' && preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $m)) {
        $title = trim(strip_tags($m[1]));
    }

    $processController = new \BlogScraper\Api\ProcessController();
    $seo = $processController->generateSeoArticle($html, $title, $model);

    $articlesController->updateSeo($articleId, $seo);

    echo json_encode([
        'success' => true,
        'final_html' => $seo['final_html'],
        'meta_title' => $seo['meta_title'],
        'meta_description' => $seo['meta_description'],
        'slug' => $seo['slug'],
        'image_seo' => $seo['image_seo'],
        'excerpt' => $seo['excerpt'],
    ], JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
