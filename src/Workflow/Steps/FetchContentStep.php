<?php

namespace BlogScraper\Workflow\Steps;

use BlogScraper\Api\ArticlesController;

class FetchContentStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        $article = $this->getArticle($context);
        
        // Ako već ima raw_html ili raw_text, ne preuzimaj ponovo
        if (!empty($article['raw_html']) || !empty($article['raw_text'])) {
            return [
                'raw_html' => $article['raw_html'] ?? '',
                'raw_text' => $article['raw_text'] ?? '',
                'article' => $article,
            ];
        }
        
        // Preuzmi sadržaj
        $articlesController = new ArticlesController();
        $fullContent = $articlesController->fetchFullContent($article['id']);
        
        return [
            'raw_html' => $fullContent['raw_html'] ?? '',
            'raw_text' => $fullContent['raw_text'] ?? '',
            'article' => $fullContent,
        ];
    }
    
    public function getName(): string
    {
        return 'Preuzmi tekst';
    }
    
    public function getDescription(): string
    {
        return 'Preuzima pun sadržaj članka sa izvorne stranice';
    }
}
