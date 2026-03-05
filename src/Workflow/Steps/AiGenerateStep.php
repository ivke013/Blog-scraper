<?php

namespace BlogScraper\Workflow\Steps;

use BlogScraper\Api\ProcessController;
use BlogScraper\Api\PromptTemplatesController;

class AiGenerateStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        // 1. Odredi input field iz config-a (default: cleaned_html)
        $inputField = $config['input_field'] ?? 'cleaned_html';
        $html = $context[$inputField] ?? $context['cleaned_html'] ?? $context['raw_html'] ?? '';
        
        if (empty($html)) {
            throw new \RuntimeException("No HTML content found in context field: {$inputField}");
        }
        
        // 2. Učitaj prompt template ako je postavljen prompt_template_id
        $prompt = null;
        if (!empty($config['prompt_template_id'])) {
            $templateController = new PromptTemplatesController();
            $template = $templateController->get((int)$config['prompt_template_id']);
            if ($template && $template['is_active']) {
                $prompt = $template['prompt_text'];
            }
        }
        
        // 3. Fallback na direktan prompt iz config-a
        if (!$prompt && !empty($config['prompt']) && trim($config['prompt']) !== '') {
            $prompt = trim($config['prompt']);
        }
        
        // 4. Fallback na source prompt
        if (!$prompt) {
            $article = $this->getArticle($context);
            $sourceId = $article['source_id'] ?? null;
            if ($sourceId) {
                $sourcesController = new \BlogScraper\Api\SourcesController();
                $source = $sourcesController->get($sourceId);
                if ($source && !empty($source['config'])) {
                    $sourceConfig = is_string($source['config']) 
                        ? json_decode($source['config'], true) 
                        : $source['config'];
                    $prompt = $sourceConfig['ai_prompt'] ?? null;
                }
            }
        }
        
        // 5. Default prompt
        if (!$prompt) {
            $prompt = 'Prepiši sledeći tekst na prirodan način, sačuvavši smisao:';
        }
        
        // 6. Odredi output field (default: processed_content)
        $outputField = $config['output_field'] ?? 'processed_content';
        
        // 7. Pripremi process config
        $processConfig = [
            'ai_prompt' => $prompt,
        ];
        
        // Dodaj model ako je postavljen
        if (!empty($config['model'])) {
            $processConfig['model'] = $config['model'];
        }
        
        // 8. Generiši AI content
        $processController = new ProcessController();
        $generatedContent = $processController->generate($html, $processConfig);
        
        // 9. Vrati rezultat u output field
        return [
            $outputField => $generatedContent,
        ];
    }
    
    public function getName(): string
    {
        return 'Generiši AI';
    }
    
    public function getDescription(): string
    {
        return 'Generiše AI verziju članka koristeći OpenAI API';
    }
}
