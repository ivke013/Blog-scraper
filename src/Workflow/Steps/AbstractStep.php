<?php

namespace BlogScraper\Workflow\Steps;

abstract class AbstractStep implements StepInterface
{
    abstract public function execute(array $context, array $config): array;
    
    public function getName(): string
    {
        return static::class;
    }
    
    public function getDescription(): string
    {
        return '';
    }
    
    /**
     * Validira da li je article_id prisutan u context-u
     */
    protected function requireArticleId(array $context): int
    {
        if (empty($context['article_id'])) {
            throw new \RuntimeException('Article ID is required');
        }
        return (int) $context['article_id'];
    }
    
    /**
     * Učitava članak iz baze ako nije već učitan
     */
    protected function getArticle(array $context): array
    {
        if (!empty($context['article'])) {
            return $context['article'];
        }
        
        $articleId = $this->requireArticleId($context);
        $controller = new \BlogScraper\Api\ArticlesController();
        $article = $controller->get($articleId);
        
        if (!$article) {
            throw new \RuntimeException("Article {$articleId} not found");
        }
        
        return $article;
    }
}
