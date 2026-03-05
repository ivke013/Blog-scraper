<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new \BlogScraper\Api\JobsController();

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    $sourceId = isset($_GET['source_id']) ? (int) $_GET['source_id'] : null;
    $categoryName = isset($_GET['category_name']) ? trim($_GET['category_name']) : null;
    $categoriesOnly = !empty($_GET['categories']);

    if ($method === 'DELETE') {
        if ($id) {
            $controller->delete($id);
        } else {
            $controller->deleteAll();
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($id) {
        $item = $controller->get($id);
        echo json_encode($item ?: ['error' => 'Not found'], JSON_UNESCAPED_UNICODE);
    } elseif ($categoriesOnly && $sourceId) {
        $names = $controller->getCategoryNames($sourceId);
        echo json_encode($names, JSON_UNESCAPED_UNICODE);
    } else {
        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 50;
        $items = $controller->list($limit, $sourceId ?: null, $categoryName);
        echo json_encode($items, JSON_UNESCAPED_UNICODE);
    }

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
