<?php

namespace BlogScraper\Workflow\Steps;

interface StepInterface
{
    /**
     * Izvršava step
     * 
     * @param array $context Kontekst sa podacima iz prethodnih koraka
     * @param array $config Konfiguracija step-a
     * @return array Rezultat izvršavanja (dodaje se u context)
     */
    public function execute(array $context, array $config): array;
    
    /**
     * Vraća naziv step-a
     */
    public function getName(): string;
    
    /**
     * Vraća opis step-a
     */
    public function getDescription(): string;
}
