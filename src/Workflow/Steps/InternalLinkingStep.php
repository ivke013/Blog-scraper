<?php

namespace BlogScraper\Workflow\Steps;

class InternalLinkingStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        $html = $context['processed_content'] ?? $context['cleaned_html'] ?? '';
        
        if (empty($html)) {
            throw new \RuntimeException('No HTML content for linking');
        }
        
        $keywords = $config['keywords'] ?? [];
        $maxLinks = (int) ($config['max_links'] ?? 5);
        $baseUrl = $config['base_url'] ?? '';
        
        // TODO: Implementirati logiku za internal linking
        // Za sada vraćamo originalni HTML
        // U budućnosti: pronaći ključne reči, pronaći relevantne članke, dodati linkove
        
        return [
            'linked_html' => $html,
            'links_added' => 0,
        ];
    }
    
    public function getName(): string
    {
        return 'Internal Linking';
    }
    
    public function getDescription(): string
    {
        return 'Dodaje interne linkove ka relevantnim člancima';
    }
}
