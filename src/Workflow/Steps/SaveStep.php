<?php

namespace BlogScraper\Workflow\Steps;

use BlogScraper\Api\ArticlesController;

class SaveStep extends AbstractStep
{
    public function execute(array $context, array $config): array
    {
        $articleId = $this->requireArticleId($context);
        $field = $config['field'] ?? 'raw_html';
        $sourceField = $config['source_field'] ?? $field; // Novi parametar - iz kog context field-a uzima vrednost
        
        // Prvo pokušaj da uzmeš vrednost iz context-a na osnovu source_field
        $value = $context[$sourceField] ?? null;
        
        // Fallback na staru logiku ako source_field nije pronađen
        if ($value === null) {
            switch ($field) {
                case 'raw_html':
                    $value = $context['raw_html'] ?? $context['cleaned_html'] ?? '';
                    break;
                case 'processed_content':
                    $value = $context['processed_content'] ?? $context['cleaned_html'] ?? '';
                    break;
                case 'raw_text':
                    $value = $context['raw_text'] ?? '';
                    break;
                default:
                    // Za druga polja, pokušaj direktno iz context-a
                    $value = $context[$field] ?? null;
                    if ($value === null) {
                        throw new \RuntimeException("No value found in context for field: {$field} (source_field: {$sourceField})");
                    }
            }
        }
        
        if (empty($value)) {
            throw new \RuntimeException("No value to save for field: {$field} (source_field: {$sourceField})");
        }
        
        $articlesController = new ArticlesController();
        
        switch ($field) {
            case 'raw_html':
                $articlesController->updateRawHtml($articleId, $value);
                break;
            case 'processed_content':
                $articlesController->updateProcessed($articleId, $value);
                break;
            default:
                // Za druga polja možemo koristiti direktan SQL update
                $db = \BlogScraper\Db\LocalDb::getConnection();
                $stmt = $db->prepare("UPDATE job_articles SET {$field} = ? WHERE id = ?");
                $stmt->execute([$value, $articleId]);
        }
        
        return [
            'saved_field' => $field,
            'saved' => true,
        ];
    }
    
    public function getName(): string
    {
        return 'Sačuvaj';
    }
    
    public function getDescription(): string
    {
        return 'Čuva podatke u bazu podataka';
    }
}
