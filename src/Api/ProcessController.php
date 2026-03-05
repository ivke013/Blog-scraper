<?php

namespace BlogScraper\Api;

/**
 * AI processing – OpenAI integracija.
 * Podešavanja u config/ai.php (api_key, model). Po izvoru u sources.config (ai_prompt, model).
 */
class ProcessController
{
    private function getAiConfig(): array
    {
        // First try database settings
        try {
            $settingsController = new SettingsController();
            $settings = $settingsController->getAll();
            
            // Check if ai_api_key exists in settings (even if empty, we should use it from DB)
            if (isset($settings['ai_api_key'])) {
                // Always return DB config if key exists (even if empty - let the caller handle empty case)
                return [
                    'api_key' => $settings['ai_api_key'] ?? '',
                    'model' => $settings['ai_model'] ?? 'gpt-4o-mini',
                ];
            }
        } catch (\Exception $e) {
            // Fallback to file
        }

        // Fallback to file only if settings table doesn't have ai_api_key
        $path = dirname(__DIR__, 2) . '/config/ai.php';
        if (!is_file($path)) {
            return [];
        }
        return (array) require $path;
    }

    public function generate(string $html, array $sourceConfig): string
    {
        $prompt = $sourceConfig['ai_prompt'] ?? 'Prepiši sledeći tekst na prirodan način, sačuvavši smisao:';
        $text = strip_tags($html);
        $text = preg_replace('/\s+/', ' ', trim($text));

        $aiConfig = $this->getAiConfig();
        $apiKey = trim((string) ($aiConfig['api_key'] ?? ''));

        if ($apiKey !== '') {
            $model = $sourceConfig['model'] ?? $aiConfig['model'] ?? 'gpt-4o-mini';
            $result = $this->callOpenAi($apiKey, $model, $prompt, $text);
            if ($result !== null) {
                return $result;
            }
        }

        $snippet = "Original (" . strlen($text) . " znakova): " . mb_substr($text, 0, 200) . "...";
        if ($apiKey !== '') {
            return "<!-- OpenAI poziv nije uspeo (mreža, SSL, firewall, rate limit 429 ili api.openai.com status) -->\n\n" . $snippet;
        }
        return "<!-- AI nije konfigurisan. Molimo unesite API ključ u Settings → AI API Key. -->\n\n" . $snippet;
    }

    private function callOpenAi(string $apiKey, string $model, string $systemPrompt, string $userContent): ?string
    {
        $url = 'https://api.openai.com/v1/chat/completions';
        $body = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userContent],
            ],
        ], JSON_UNESCAPED_UNICODE);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  =>
                    "Content-Type: application/json\r\n" .
                    "Authorization: Bearer " . $apiKey . "\r\n",
                'content' => $body,
                'timeout' => 60,
            ],
        ]);

        $response = @file_get_contents($url, false, $ctx);
        if ($response === false) {
            return null;
        }
        $data = json_decode($response, true);
        $content = $data['choices'][0]['message']['content'] ?? null;
        return $content !== null ? trim($content) : null;
    }

    /**
     * SEO Generate: cleaned HTML + naslov -> final_html, meta_title, meta_description, slug, image_seo, excerpt.
     * Koristi Chat Completions sa response_format json_object. Na 429 bez retry (1 zahtev po kliku); na 5xx retry 2× (2s, 4s).
     * @param string $cleanedHtml Očišćen HTML sadržaj
     * @param string $title Naslov članka
     * @param string|null $model Override model (ako je null, koristi se iz settings)
     * @param string|null $customPrompt Custom prompt (ako je null, koristi se default SEO prompt)
     * @return array{final_html: string, meta_title: string, meta_description: string, slug: string, image_seo: array, excerpt: string}
     * @throws \RuntimeException na 401/403/400 ili nakon iscrpljenih retry
     */
    public function generateSeoArticle(string $cleanedHtml, string $title = '', ?string $model = null, ?string $customPrompt = null): array
    {
        $aiConfig = $this->getAiConfig();
        $apiKey = trim((string) ($aiConfig['api_key'] ?? ''));
        if ($apiKey === '') {
            throw new \RuntimeException('AI nije konfigurisan. Molimo unesite API ključ u Settings → AI API Key.');
        }
        
        // Use provided model or fallback to settings/default
        if ($model === null) {
            $model = $aiConfig['model'] ?? 'gpt-4o-mini';
        }
        
        // Legacy model name mapping (only if model contains legacy patterns)
        if (stripos($model, 'gpt-4.1') !== false) {
            $model = 'gpt-4.1-mini';
        } elseif (stripos($model, 'gpt-4') !== false && $model !== 'gpt-4o' && $model !== 'gpt-4-turbo' && $model !== 'gpt-4o-mini') {
            $model = 'gpt-4o-mini';
        }

        // Use custom prompt if provided, otherwise use default SEO prompt
        if ($customPrompt !== null && trim($customPrompt) !== '') {
            $systemPrompt = $customPrompt;
        } else {
            $systemPrompt = <<<'PROMPT'
Ti si medicinski urednik i SEO urednik. Preuredi tekst tako da bude unikatan, proširen i bolje organizovan.
Pravila: Jezik isključivo srpski (sr-RS). Ne izmišljaj činjenice, statistike, studije, "dokazano", "garantuje", "100%", "sigurno leči".
Struktura: tačno jedan H1; ostatak H2 sekcije + H3 podsekcije. FAQ: H2 "Česta pitanja", svako pitanje H3, odgovor običan tekst.
Bez <hr> i bez podvlačenja. Ako se pominju slike – samo predloži filename i alt u image_seo. Linkove možeš zadržati po smislu, URL ne mora biti isti.
SEO: jasni H2 naslovi, logičan redosled, objašnjenja, praktični saveti, kada se javiti lekaru.
Vrati isključivo validan JSON sa ključevima: final_html, meta_title (do ~60 znakova), meta_description (do ~160), slug (latinica, mala slova, crte), image_seo (objekat sa filename i alt), excerpt (2–3 rečenice).
PROMPT;
        }

        $userContent = "Naslov: " . ($title !== '' ? $title : '(izvuci iz sadržaja)') . "\n\nHTML sadržaj za preuredivanje:\n" . $cleanedHtml;

        $maxAttempts = 3;
        $backoff = [2, 4];
        $lastException = null;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            try {
                $json = $this->callOpenAiSeo($apiKey, $model, $systemPrompt, $userContent);
                if ($json !== null) {
                    return $this->parseSeoResponse($json);
                }
            } catch (\RuntimeException $e) {
                $msg = $e->getMessage();
                if (preg_match('/\b(401|403|400)\b/', $msg) || strpos($msg, 'Invalid') !== false) {
                    throw $e;
                }
                if (strpos($msg, '429') !== false) {
                    throw new \RuntimeException(
                        'OpenAI odbio zahtev (429 – prekoračen limit na tvom nalogu). '
                        . 'Sačekaj 2–3 minuta pa ponovo klikni Generiši. '
                        . 'Proveri na platform.openai.com → Usage koliko zahteva u minuti ti plan dozvoljava.'
                    );
                }
                $lastException = $e;
            }
            if ($attempt < $maxAttempts - 1) {
                sleep($backoff[$attempt]);
            }
        }
        throw $lastException ?? new \RuntimeException('OpenAI poziv nije uspeo.');
    }

    private function callOpenAiSeo(string $apiKey, string $model, string $systemPrompt, string $userContent): ?string
    {
        $url = 'https://api.openai.com/v1/chat/completions';
        $body = json_encode([
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userContent],
            ],
            'response_format' => ['type' => 'json_object'],
            'max_tokens' => 4096,
        ], JSON_UNESCAPED_UNICODE);

        $ctx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  =>
                    "Content-Type: application/json\r\n" .
                    "Authorization: Bearer " . $apiKey . "\r\n",
                'content' => $body,
                'timeout' => 90,
            ],
        ]);

        $response = @file_get_contents($url, false, $ctx);
        $status = 0;
        if (!empty($http_response_header) && preg_match('/^HTTP\/\S+\s+(\d+)/', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }
        if ($status >= 400) {
            $data = $response !== false ? json_decode($response, true) : [];
            $errMsg = isset($data['error']['message']) ? $data['error']['message'] : (isset($data['error']['code']) ? $data['error']['code'] : "HTTP $status");
            throw new \RuntimeException("OpenAI API: $errMsg (HTTP $status)");
        }
        if ($response === false) {
            return null;
        }
        $data = json_decode($response, true);
        $content = $data['choices'][0]['message']['content'] ?? null;
        return $content !== null ? trim($content) : null;
    }

    private function parseSeoResponse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Invalid AI response format: not JSON');
        }
        $imageSeo = $data['image_seo'] ?? [];
        if (!is_array($imageSeo)) {
            $imageSeo = ['filename' => '', 'alt' => ''];
        }
        return [
            'final_html' => (string) ($data['final_html'] ?? ''),
            'meta_title' => mb_substr((string) ($data['meta_title'] ?? ''), 0, 70),
            'meta_description' => mb_substr((string) ($data['meta_description'] ?? ''), 0, 170),
            'slug' => (string) ($data['slug'] ?? ''),
            'image_seo' => ['filename' => (string) ($imageSeo['filename'] ?? ''), 'alt' => (string) ($imageSeo['alt'] ?? '')],
            'excerpt' => (string) ($data['excerpt'] ?? ''),
        ];
    }
}
