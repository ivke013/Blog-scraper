<?php

namespace BlogScraper\Parsers;

abstract class AbstractSourceParser
{
    protected string $baseUrl;
    protected array $config;

    public function __construct(string $baseUrl, array $config = [])
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->config = $config;
    }

    /**
     * Scan category URL and return articles + pagination info
     * @return array{articles_count: int, has_pagination: bool, articles: array, pagination_info: ?array}
     */
    abstract public function scanCategory(string $url): array;

    /**
     * Get articles from a single page HTML
     * @return array<array{url: string, title: ?string, excerpt: ?string}>
     */
    abstract public function getArticlesFromPage(string $html, string $pageUrl): array;

    /**
     * Get pagination info (next page URL, total pages, etc.)
     */
    abstract public function getPaginationInfo(string $html): ?array;

    protected function fetchHtml(string $url): string
    {
        $scrapingSettings = $this->config['scraping_settings'] ?? [];
        $timeout = $scrapingSettings['timeout'] ?? 30;
        $userAgent = $scrapingSettings['user_agent'] ?? 
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
        
        $ctx = stream_context_create([
            'http' => [
                'timeout' => $timeout,
                'user_agent' => $userAgent,
            ],
        ]);
        $html = @file_get_contents($url, false, $ctx);
        if ($html === false) {
            throw new \RuntimeException("Failed to fetch: $url");
        }
        return $html;
    }

    /**
     * Make URL absolute
     */
    protected function resolveUrl(string $href, string $baseUrl): string
    {
        if (preg_match('#^https?://#', $href)) {
            return $href;
        }
        if (str_starts_with($href, '//')) {
            return 'https:' . $href;
        }
        $base = parse_url($baseUrl);
        $host = ($base['scheme'] ?? 'https') . '://' . ($base['host'] ?? '');
        if (str_starts_with($href, '/')) {
            return $host . $href;
        }
        $path = isset($base['path']) ? preg_replace('#/[^/]*$#', '/', $base['path']) : '/';
        return $host . $path . ltrim($href, '/');
    }
}
