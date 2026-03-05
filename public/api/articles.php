<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new \BlogScraper\Api\ArticlesController();

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $jobId = isset($_GET['job_id']) ? (int) $_GET['job_id'] : null;
    $sourceId = isset($_GET['source_id']) ? (int) $_GET['source_id'] : null;
    $categoryName = isset($_GET['category_name']) ? trim($_GET['category_name']) : null;
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $action = $_GET['action'] ?? null;
    $input = $method === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?? []) : [];
    if (!$id && !empty($input['id'])) {
        $id = (int) $input['id'];
    }

    if ($method === 'DELETE') {
        if ($id) {
            $controller->delete($id);
        } elseif ($jobId) {
            $controller->deleteByJob($jobId);
        } else {
            throw new \RuntimeException('Provide id or job_id for DELETE');
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'fetch_content' && $id) {
        $article = $controller->fetchFullContent($id);
        echo json_encode($article, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($id) {
        $item = $controller->get($id);
        echo json_encode($item ?: ['error' => 'Not found'], JSON_UNESCAPED_UNICODE);
    } elseif ($jobId) {
        $items = $controller->listByJob($jobId);
        echo json_encode($items, JSON_UNESCAPED_UNICODE);
    } elseif ($sourceId) {
        $items = $controller->listBySource($sourceId, $categoryName ?: null);
        echo json_encode($items, JSON_UNESCAPED_UNICODE);
    } else {
        throw new \RuntimeException('Provide job_id, source_id, or id');
    }

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
