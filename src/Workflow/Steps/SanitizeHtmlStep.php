<?php

namespace BlogScraper\Workflow\Steps;

use BlogScraper\HtmlSanitizer;

class SanitizeHtmlStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        $html = $context['raw_html'] ?? $context['raw_text'] ?? '';
        
        if (empty($html)) {
            throw new \RuntimeException('No HTML content to sanitize');
        }
        
        $article = $this->getArticle($context);
        $sourceId = $article['source_id'] ?? null;
        
        // Učitaj source config za HTML sanitizaciju
        $sanitizeConfig = [];
        if ($sourceId) {
            $sourcesController = new \BlogScraper\Api\SourcesController();
            $source = $sourcesController->get($sourceId);
            if ($source && !empty($source['config'])) {
                $sourceConfig = is_string($source['config']) 
                    ? json_decode($source['config'], true) 
                    : $source['config'];
                
                if (!empty($sourceConfig['allowed_html_tags'])) {
                    $sanitizeConfig['allowed_html_tags'] = $sourceConfig['allowed_html_tags'];
                }
                if (!empty($sourceConfig['blocked_html_tags'])) {
                    $sanitizeConfig['blocked_html_tags'] = $sourceConfig['blocked_html_tags'];
                }
                if (!empty($sourceConfig['allowed_attributes'])) {
                    $sanitizeConfig['allowed_attributes'] = $sourceConfig['allowed_attributes'];
                }
            }
        }
        
        // Merge sa config iz step-a (ako je prosleđen)
        if (!empty($config['allowed_html_tags'])) {
            $sanitizeConfig['allowed_html_tags'] = $config['allowed_html_tags'];
        }
        if (!empty($config['blocked_html_tags'])) {
            $sanitizeConfig['blocked_html_tags'] = $config['blocked_html_tags'];
        }
        if (!empty($config['allowed_attributes'])) {
            $sanitizeConfig['allowed_attributes'] = $config['allowed_attributes'];
        }
        
        $cleanedHtml = HtmlSanitizer::sanitize($html, $sanitizeConfig);
        
        return [
            'cleaned_html' => $cleanedHtml,
        ];
    }
    
    public function getName(): string
    {
        return 'Očisti HTML';
    }
    
    public function getDescription(): string
    {
        return 'Uklanja nepotrebne HTML tagove i elemente prema konfiguraciji';
    }
}
