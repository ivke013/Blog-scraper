<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new \BlogScraper\Api\PromptTemplatesController();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        if ($id) {
            $item = $controller->get($id);
            echo json_encode($item ?: ['error' => 'Not found'], JSON_UNESCAPED_UNICODE);
        } else {
            $category = isset($_GET['category']) ? trim($_GET['category']) : null;
            $search = isset($_GET['search']) ? trim($_GET['search']) : null;
            $items = $controller->list($category, $search);
            echo json_encode($items, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    if ($method === 'POST') {
        $id = $controller->create($input);
        echo json_encode(['id' => $id, 'success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
        if (!$id) {
            throw new \RuntimeException('Missing id');
        }
        $controller->update($id, $input);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);
        if (!$id) {
            throw new \RuntimeException('Missing id');
        }
        $controller->delete($id);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
