<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new \BlogScraper\Api\SettingsController();

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'GET') {
        $items = $controller->getAll();
        echo json_encode($items, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $controller->update($input);
        
        // Reset LocalDb connection if database settings changed
        if (isset($input['local_db_host']) || isset($input['local_db_name']) || 
            isset($input['local_db_username']) || isset($input['local_db_password'])) {
            \BlogScraper\Db\LocalDb::resetConnection();
        }
        
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);

} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
