<?php

require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new \BlogScraper\Api\WorkflowController();

try {
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
        $sourceId = isset($_GET['source_id']) ? (int) $_GET['source_id'] : null;
        $articleId = isset($_GET['article_id']) ? (int) $_GET['article_id'] : null;
        
        if ($id) {
            $item = $controller->getTemplate($id);
            echo json_encode($item ?: ['error' => 'Not found'], JSON_UNESCAPED_UNICODE);
        } elseif ($articleId) {
            // Vrati execution history za članak
            $executions = $controller->getExecutions($articleId);
            echo json_encode($executions, JSON_UNESCAPED_UNICODE);
        } else {
            // Lista template-a
            $items = $controller->listTemplates($sourceId);
            echo json_encode($items, JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    
    if ($method === 'POST') {
        $action = $input['action'] ?? 'save';
        
        if ($action === 'execute_step') {
            // Izvrši jedan korak workflow-a (za step-by-step izvršavanje)
            $articleId = (int) ($input['article_id'] ?? 0);
            $templateId = (int) ($input['template_id'] ?? 0);
            $stepIndex = (int) ($input['step_index'] ?? 0);
            
            if (!$articleId || !$templateId) {
                throw new \RuntimeException('article_id and template_id are required');
            }
            
            $result = $controller->executeWorkflowStep($articleId, $templateId, $stepIndex);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } elseif ($action === 'execute') {
            // Izvrši workflow
            $articleId = (int) ($input['article_id'] ?? 0);
            $templateId = (int) ($input['template_id'] ?? 0);
            
            if (!$articleId || !$templateId) {
                throw new \RuntimeException('article_id and template_id are required');
            }
            
            $result = $controller->executeWorkflow($articleId, $templateId);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } else {
            // Kreiraj template
            $id = $controller->saveTemplate($input);
            echo json_encode(['id' => $id, 'success' => true], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
    
    if ($method === 'PUT' || $method === 'PATCH') {
        // Ažuriraj template
        $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
        if (!$id) {
            throw new \RuntimeException('Missing id');
        }
        $input['id'] = $id;
        $controller->saveTemplate($input);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    if ($method === 'DELETE') {
        $id = (int) ($_GET['id'] ?? $input['id'] ?? 0);
        if (!$id) {
            throw new \RuntimeException('Missing id');
        }
        $controller->deleteTemplate($id);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
