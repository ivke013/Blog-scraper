<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && isset($_GET['action'])) {
    $controller = new \BlogScraper\Api\ScanController();
    if ($_GET['action'] === 'suggest_category') {
        $sourceId = (int) ($_GET['source_id'] ?? 0);
        $categoryUrl = trim($_GET['category_url'] ?? '');
        if (!$sourceId || !$categoryUrl) {
            echo json_encode(['suggested_name' => '', 'already_exists' => false], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $suggested = $controller->suggestCategoryFromUrl($categoryUrl);
            echo json_encode(['suggested_name' => $suggested], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            echo json_encode(['suggested_name' => '', 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    if ($_GET['action'] === 'check_category') {
        $sourceId = (int) ($_GET['source_id'] ?? 0);
        $categoryName = trim($_GET['category_name'] ?? '');
        if (!$sourceId || $categoryName === '') {
            echo json_encode(['already_exists' => false], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $alreadyExists = $controller->categoryExistsForSource($sourceId, $categoryName);
            echo json_encode(['already_exists' => $alreadyExists], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            echo json_encode(['already_exists' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$sourceId = (int) ($input['source_id'] ?? 0);
$categoryUrl = trim($input['category_url'] ?? '');
$categoryName = trim($input['category_name'] ?? '') ?: null;

if (!$sourceId || !$categoryUrl) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing source_id or category_url']);
    exit;
}

try {
    $controller = new \BlogScraper\Api\ScanController();
    $result = $controller->scan($sourceId, $categoryUrl, $categoryName);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
