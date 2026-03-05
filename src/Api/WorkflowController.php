<?php

namespace BlogScraper\Api;

use BlogScraper\Db\LocalDb;
use BlogScraper\Workflow\WorkflowEngine;
use PDO;

class WorkflowController
{
    private PDO $db;
    
    public function __construct()
    {
        $this->db = LocalDb::getConnection();
    }
    
    /**
     * Vraća listu workflow template-a
     */
    public function listTemplates(?int $sourceId = null): array
    {
        $sql = "SELECT * FROM workflow_templates WHERE is_active = 1";
        $params = [];
        
        if ($sourceId !== null) {
            $sql .= " AND (source_id = ? OR source_id IS NULL)";
            $params[] = $sourceId;
        }
        
        $sql .= " ORDER BY source_id IS NULL, created_at DESC, name";
        
        $stmt = $params ? $this->db->prepare($sql) : $this->db->query($sql);
        if ($params) {
            $stmt->execute($params);
        }
        
        $templates = $stmt->fetchAll();
        
        // Dekoduj JSON steps
        foreach ($templates as &$template) {
            if (!empty($template['steps'])) {
                $template['steps'] = is_string($template['steps']) 
                    ? json_decode($template['steps'], true) 
                    : $template['steps'];
            }
        }
        
        return $templates;
    }
    
    /**
     * Vraća jedan workflow template
     */
    public function getTemplate(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM workflow_templates WHERE id = ?");
        $stmt->execute([$id]);
        $template = $stmt->fetch();
        
        if ($template && !empty($template['steps'])) {
            $template['steps'] = is_string($template['steps']) 
                ? json_decode($template['steps'], true) 
                : $template['steps'];
        }
        
        return $template ?: null;
    }
    
    /**
     * Kreira ili ažurira workflow template
     */
    public function saveTemplate(array $data): int
    {
        $id = isset($data['id']) ? (int) $data['id'] : null;
        $name = $data['name'] ?? '';
        $sourceId = !empty($data['source_id']) ? (int) $data['source_id'] : null;
        $description = $data['description'] ?? '';
        $steps = $data['steps'] ?? [];
        $isActive = isset($data['is_active']) ? (int) $data['is_active'] : 1;
        
        if (empty($name)) {
            throw new \RuntimeException('Template name is required');
        }
        
        $stepsJson = json_encode($steps, JSON_UNESCAPED_UNICODE);
        
        if ($id) {
            // Update
            $stmt = $this->db->prepare("
                UPDATE workflow_templates SET
                    name = ?,
                    source_id = ?,
                    description = ?,
                    steps = ?,
                    is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $sourceId, $description, $stepsJson, $isActive, $id]);
            return $id;
        } else {
            // Insert
            $stmt = $this->db->prepare("
                INSERT INTO workflow_templates (name, source_id, description, steps, is_active)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $sourceId, $description, $stepsJson, $isActive]);
            return (int) $this->db->lastInsertId();
        }
    }
    
    /**
     * Briše workflow template
     */
    public function deleteTemplate(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM workflow_templates WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Izvršava workflow za članak
     */
    public function executeWorkflow(int $articleId, int $templateId): array
    {
        $template = $this->getTemplate($templateId);
        if (!$template) {
            throw new \RuntimeException('Workflow template not found');
        }
        
        $steps = $template['steps'] ?? [];
        if (empty($steps)) {
            throw new \RuntimeException('Workflow template has no steps');
        }
        
        // Kreiraj execution record
        $executionId = $this->createExecution($articleId, $templateId);
        
        try {
            // Ažuriraj status na running
            $this->updateExecutionStatus($executionId, 'running');
            
            // Izvrši workflow
            $engine = new WorkflowEngine();
            $results = $engine->execute($articleId, $steps);
            
            // Sačuvaj rezultate
            $this->updateExecutionResults($executionId, $results, 'completed');
            
            return [
                'execution_id' => $executionId,
                'status' => 'completed',
                'results' => $results,
            ];
        } catch (\Throwable $e) {
            $this->updateExecutionResults($executionId, [], 'failed', $e->getMessage());
            throw $e;
        }
    }
    
    private function createExecution(int $articleId, int $templateId): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO workflow_executions (article_id, workflow_template_id, status, started_at)
            VALUES (?, ?, 'pending', NOW())
        ");
        $stmt->execute([$articleId, $templateId]);
        return (int) $this->db->lastInsertId();
    }
    
    private function updateExecutionStatus(int $executionId, string $status): void
    {
        $stmt = $this->db->prepare("
            UPDATE workflow_executions SET status = ?, started_at = COALESCE(started_at, NOW())
            WHERE id = ?
        ");
        $stmt->execute([$status, $executionId]);
    }
    
    private function updateExecutionResults(int $executionId, array $results, string $status, ?string $error = null): void
    {
        $stmt = $this->db->prepare("
            UPDATE workflow_executions SET
                status = ?,
                step_results = ?,
                error_message = ?,
                completed_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $status,
            json_encode($results, JSON_UNESCAPED_UNICODE),
            $error,
            $executionId,
        ]);
    }
    
    /**
     * Vraća execution history za članak
     */
    public function getExecutions(int $articleId): array
    {
        $stmt = $this->db->prepare("
            SELECT e.*, t.name as template_name
            FROM workflow_executions e
            LEFT JOIN workflow_templates t ON e.workflow_template_id = t.id
            WHERE e.article_id = ?
            ORDER BY e.created_at DESC
        ");
        $stmt->execute([$articleId]);
        $executions = $stmt->fetchAll();
        
        foreach ($executions as &$exec) {
            if (!empty($exec['step_results'])) {
                $exec['step_results'] = is_string($exec['step_results'])
                    ? json_decode($exec['step_results'], true)
                    : $exec['step_results'];
            }
        }
        
        return $executions;
    }
    
    /**
     * Izvršava jedan korak workflow-a (za step-by-step izvršavanje)
     */
    public function executeWorkflowStep(int $articleId, int $templateId, int $stepIndex): array
    {
        $template = $this->getTemplate($templateId);
        if (!$template) {
            throw new \RuntimeException('Workflow template not found');
        }
        
        $steps = $template['steps'] ?? [];
        if (empty($steps)) {
            throw new \RuntimeException('Workflow template has no steps');
        }
        
        // Sortiraj stepove
        usort($steps, function($a, $b) {
            return ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
        });
        
        if (!isset($steps[$stepIndex])) {
            throw new \RuntimeException('Step index out of range');
        }
        
        $step = $steps[$stepIndex];
        $stepConfig = $step['config'] ?? [];
        
        // Učitaj postojeći context (ako postoji execution)
        $context = $this->loadExecutionContext($articleId, $templateId);
        
        // Kreiraj ili ažuriraj execution record
        $executionId = $this->getOrCreateExecution($articleId, $templateId);
        
        // Izvrši samo ovaj korak
        $engine = new WorkflowEngine();
        $stepHandlers = [
            'fetch' => new \BlogScraper\Workflow\Steps\FetchContentStep(),
            'sanitize' => new \BlogScraper\Workflow\Steps\SanitizeHtmlStep(),
            'save' => new \BlogScraper\Workflow\Steps\SaveStep(),
            'ai_generate' => new \BlogScraper\Workflow\Steps\AiGenerateStep(),
            'ai_seo_check' => new \BlogScraper\Workflow\Steps\AiSeoCheckStep(),
            'linking' => new \BlogScraper\Workflow\Steps\InternalLinkingStep(),
        ];
        
        $handler = $stepHandlers[$step['type']] ?? null;
        
        if (!$handler) {
            throw new \RuntimeException("Unknown step type: {$step['type']}");
        }
        
        try {
            // Ažuriraj status na running
            $this->updateExecutionStatus($executionId, 'running');
            
            // Izvrši korak
            $result = $handler->execute($context, $stepConfig);
            $context = array_merge($context, $result);
            
            // Sačuvaj context za sledeći korak
            $this->saveExecutionContext($executionId, $context);
            
            // Proveri da li je poslednji korak
            $isLast = $stepIndex === count($steps) - 1;
            if ($isLast) {
                // Završi execution
                $this->updateExecutionResults($executionId, [$stepIndex => $result], 'completed');
            }
            
            return [
                'status' => 'completed',
                'step_index' => $stepIndex,
                'step_name' => $handler->getName(),
                'step_type' => $step['type'],
                'result' => $result,
                'is_last' => $isLast,
                'total_steps' => count($steps),
            ];
        } catch (\Throwable $e) {
            $this->updateExecutionResults($executionId, [], 'failed', $e->getMessage());
            return [
                'status' => 'failed',
                'step_index' => $stepIndex,
                'error' => $e->getMessage(),
            ];
        }
    }
    
    /**
     * Učitava execution context za step-by-step izvršavanje
     */
    private function loadExecutionContext(int $articleId, int $templateId): array
    {
        $stmt = $this->db->prepare("
            SELECT step_results FROM workflow_executions
            WHERE article_id = ? AND workflow_template_id = ? AND status = 'running'
            ORDER BY started_at DESC LIMIT 1
        ");
        $stmt->execute([$articleId, $templateId]);
        $row = $stmt->fetch();
        
        if ($row && $row['step_results']) {
            $context = json_decode($row['step_results'], true);
            if (is_array($context)) {
                return $context;
            }
        }
        
        // Default context
        return [
            'article_id' => $articleId,
            'article' => null,
        ];
    }
    
    /**
     * Čuva execution context za step-by-step izvršavanje
     */
    private function saveExecutionContext(int $executionId, array $context): void
    {
        $stmt = $this->db->prepare("
            UPDATE workflow_executions SET step_results = ?
            WHERE id = ?
        ");
        $stmt->execute([
            json_encode($context, JSON_UNESCAPED_UNICODE),
            $executionId
        ]);
    }
    
    /**
     * Vraća ili kreira execution record
     */
    private function getOrCreateExecution(int $articleId, int $templateId): int
    {
        // Prvo pokušaj da nađeš postojeći running execution
        $stmt = $this->db->prepare("
            SELECT id FROM workflow_executions
            WHERE article_id = ? AND workflow_template_id = ? AND status = 'running'
            ORDER BY started_at DESC LIMIT 1
        ");
        $stmt->execute([$articleId, $templateId]);
        $row = $stmt->fetch();
        
        if ($row) {
            return (int) $row['id'];
        }
        
        // Kreiraj novi execution
        return $this->createExecution($articleId, $templateId);
    }
}
