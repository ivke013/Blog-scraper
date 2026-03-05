<?php

namespace BlogScraper\Workflow;

use BlogScraper\Workflow\Steps\StepInterface;
use BlogScraper\Workflow\Steps\FetchContentStep;
use BlogScraper\Workflow\Steps\SanitizeHtmlStep;
use BlogScraper\Workflow\Steps\SaveStep;
use BlogScraper\Workflow\Steps\AiGenerateStep;
use BlogScraper\Workflow\Steps\AiSeoCheckStep;
use BlogScraper\Workflow\Steps\InternalLinkingStep;

class WorkflowEngine
{
    private array $stepHandlers = [];
    
    public function __construct()
    {
        // Registruj step handlere
        $this->stepHandlers = [
            'fetch' => new FetchContentStep(),
            'sanitize' => new SanitizeHtmlStep(),
            'save' => new SaveStep(),
            'ai_generate' => new AiGenerateStep(),
            'ai_seo_check' => new AiSeoCheckStep(),
            'linking' => new InternalLinkingStep(),
        ];
    }
    
    /**
     * Izvršava workflow za dati članak
     * 
     * @param int $articleId ID članka
     * @param array $workflowSteps Array step definicija
     * @param array $initialContext Početni kontekst (opciono)
     * @return array Rezultati izvršavanja
     */
    public function execute(int $articleId, array $workflowSteps, array $initialContext = []): array
    {
        $results = [];
        $context = array_merge([
            'article_id' => $articleId,
            'article' => null,
        ], $initialContext);
        
        // Sortiraj stepove po order
        usort($workflowSteps, function($a, $b) {
            return ($a['order'] ?? 0) <=> ($b['order'] ?? 0);
        });
        
        foreach ($workflowSteps as $stepIndex => $step) {
            $stepId = $step['id'] ?? "step_{$stepIndex}";
            $stepType = $step['type'] ?? '';
            $stepConfig = $step['config'] ?? [];
            
            $handler = $this->stepHandlers[$stepType] ?? null;
            if (!$handler) {
                $results[$stepId] = [
                    'status' => 'failed',
                    'error' => "Unknown step type: {$stepType}",
                ];
                continue;
            }
            
            try {
                $result = $handler->execute($context, $stepConfig);
                $context = array_merge($context, $result);
                $results[$stepId] = [
                    'status' => 'completed',
                    'output' => $result,
                ];
            } catch (\Throwable $e) {
                $results[$stepId] = [
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
                // Opciono: zaustavi izvršavanje na grešci
                // break;
            }
        }
        
        return $results;
    }
    
    /**
     * Registruje custom step handler
     */
    public function registerStep(string $type, StepInterface $handler): void
    {
        $this->stepHandlers[$type] = $handler;
    }
    
    /**
     * Vraća listu dostupnih step tipova
     */
    public function getAvailableStepTypes(): array
    {
        return array_keys($this->stepHandlers);
    }
}
