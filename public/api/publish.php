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
$jobId = (int) ($input['job_id'] ?? 0);

if (!$articleId && !$jobId) {
    http_response_code(400);
    echo json_encode(['error' => 'Provide article_id or job_id']);
    exit;
}

try {
    $controller = new \BlogScraper\Api\PublishController();

    if ($jobId) {
        $result = $controller->publishJob($jobId);
    } else {
        $result = $controller->publishArticle($articleId);
    }

    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
