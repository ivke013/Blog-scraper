<?php

namespace BlogScraper\Workflow\Steps;

use BlogScraper\Api\ProcessController;
use BlogScraper\Api\ArticlesController;
use BlogScraper\Api\PromptTemplatesController;

class AiSeoCheckStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        // 1. Odredi input field iz config-a (default: processed_content)
        $inputField = $config['input_field'] ?? 'processed_content';
        $html = $context[$inputField] ?? $context['cleaned_html'] ?? $context['processed_content'] ?? '';
        
        if (empty($html)) {
            throw new \RuntimeException("No HTML content found in context field: {$inputField}");
        }
        
        $article = $this->getArticle($context);
        $title = $article['title'] ?? '';
        
        // 2. Učitaj prompt template ako je postavljen prompt_template_id
        $customPrompt = null;
        if (!empty($config['prompt_template_id'])) {
            $templateController = new PromptTemplatesController();
            $template = $templateController->get((int)$config['prompt_template_id']);
            if ($template && $template['is_active']) {
                $customPrompt = $template['prompt_text'];
            }
        }
        
        // 3. Fallback na direktan prompt iz config-a
        if (!$customPrompt && !empty($config['prompt']) && trim($config['prompt']) !== '') {
            $customPrompt = trim($config['prompt']);
        }
        
        // 4. Odredi model (ako je postavljen)
        $model = !empty($config['model']) ? $config['model'] : null;
        
        // 5. Generiši SEO
        $processController = new ProcessController();
        $seo = $processController->generateSeoArticle($html, $title, $model, $customPrompt);
        
        // 6. Sačuvaj SEO podatke
        $articlesController = new ArticlesController();
        $articlesController->updateSeo($article['id'], $seo);
        
        return [
            'seo_checked' => true,
            'meta_title' => $seo['meta_title'] ?? '',
            'meta_description' => $seo['meta_description'] ?? '',
            'slug' => $seo['slug'] ?? '',
            'excerpt' => $seo['excerpt'] ?? '',
            'image_seo' => $seo['image_seo'] ?? null,
            'final_html' => $seo['final_html'] ?? $html,
            'processed_content' => $seo['final_html'] ?? $html, // Za kompatibilnost sa sledećim koracima
        ];
    }
    
    public function getName(): string
    {
        return 'AI provera SEO';
    }
    
    public function getDescription(): string
    {
        return 'Proverava i optimizuje SEO elemente članka';
    }
}
