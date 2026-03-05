<?php

namespace BlogScraper\Parsers;

use DOMDocument;
use DOMXPath;

class ZdravljeInfoParser extends AbstractSourceParser
{
    // Selectors for zdravlje-info.rs (WordPress with typical theme structure)
    private const ARTICLE_SELECTOR = 'article, .post, .jeg_postblock, .entry';
    private const TITLE_SELECTOR = 'h2 a, h3 a, .jeg_post_title a, .entry-title a';
    private const EXCERPT_SELECTOR = '.excerpt, .jeg_post_excerpt, .entry-summary';

    public function scanCategory(string $url): array
    {
        $allArticles = [];
        $currentUrl = $url;
        $hasPagination = false;
        $paginationInfo = null;

        do {
            $html = $this->fetchHtml($currentUrl);
            $articles = $this->getArticlesFromPage($html, $currentUrl);
            $allArticles = array_merge($allArticles, $articles);

            $paginationInfo = $this->getPaginationInfo($html);
            if ($paginationInfo && !empty($paginationInfo['next_url'])) {
                $hasPagination = true;
                $currentUrl = $paginationInfo['next_url'];
                // Avoid infinite loop - limit to first 5 pages for scan
                if (($paginationInfo['current_page'] ?? 1) >= 5) {
                    break;
                }
            } else {
                break;
            }
        } while (true);

        return [
            'articles_count' => count($allArticles),
            'has_pagination' => $hasPagination,
            'articles' => $allArticles,
            'pagination_info' => $paginationInfo,
        ];
    }

    public function getArticlesFromPage(string $html, string $pageUrl): array
    {
        $articles = [];
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        // Try multiple article container selectors
        $containers = $xpath->query(
            "//article | //*[contains(@class,'post')] | //*[contains(@class,'jeg_postblock')] | //*[contains(@class,'entry') and not(contains(@class,'entry-title'))]"
        );

        if ($containers->length === 0) {
            // Fallback: find all h2/h3 with links that look like post links
            $links = $xpath->query("//a[starts-with(@href,'" . $this->baseUrl . "') and not(contains(@href,'/author/')) and not(contains(@href,'/tag/')) and not(contains(@href,'/page/'))]");
            $seen = [];
            foreach ($links as $link) {
                $href = trim($link->getAttribute('href'));
                if (empty($href) || isset($seen[$href])) {
                    continue;
                }
                // Skip category/index pages - posts usually have longer paths
                $path = parse_url($href, PHP_URL_PATH);
                $parts = array_filter(explode('/', $path ?? ''));
                if (count($parts) < 2) {
                    continue;
                }
                $seen[$href] = true;
                $title = trim($link->textContent);
                if (strlen($title) < 5) {
                    continue;
                }
                $articles[] = [
                    'url' => $this->resolveUrl($href, $pageUrl),
                    'title' => $title,
                    'excerpt' => null,
                ];
            }
            return $articles;
        }

        foreach ($containers as $container) {
            $titleNode = $xpath->query(".//h2/a | .//h3/a | .//*[contains(@class,'post_title')]//a | .//*[contains(@class,'entry-title')]//a", $container)->item(0);
            if (!$titleNode) {
                continue;
            }
            $href = trim($titleNode->getAttribute('href'));
            if (empty($href) || str_contains($href, '/author/') || str_contains($href, '/tag/')) {
                continue;
            }
            $url = $this->resolveUrl($href, $pageUrl);
            $title = trim($titleNode->textContent);

            $excerptNode = $xpath->query(".//*[contains(@class,'excerpt')] | .//*[contains(@class,'post_excerpt')] | .//*[contains(@class,'entry-summary')]", $container)->item(0);
            $excerpt = $excerptNode ? trim($excerptNode->textContent) : null;

            $articles[] = [
                'url' => $url,
                'title' => $title ?: 'Untitled',
                'excerpt' => $excerpt,
            ];
        }

        return $articles;
    }

    public function getPaginationInfo(string $html): ?array
    {
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $nextLink = $xpath->query("//a[contains(@class,'next') or contains(@rel,'next') or normalize-space(text())='»' or normalize-space(text())='›']")->item(0);
        if ($nextLink) {
            $href = $nextLink->getAttribute('href');
            if (!empty($href)) {
                return [
                    'next_url' => $this->resolveUrl($href, $this->baseUrl),
                    'current_page' => 1,
                ];
            }
        }

        return null;
    }

    /**
     * Fetch full article content (for process step)
     */
    public function fetchArticleContent(string $url): array
    {
        $html = $this->fetchHtml($url);
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $titleNode = $xpath->query("//h1 | //*[contains(@class,'entry-title')] | //*[contains(@class,'post_title')]")->item(0);
        $title = $titleNode ? trim($titleNode->textContent) : null;

        $contentNode = $xpath->query("//*[contains(@class,'entry-content')] | //*[contains(@class,'post_content')] | //article//*[contains(@class,'content')]")->item(0);
        $rawHtml = $contentNode ? $dom->saveHTML($contentNode) : '';
        if ($title !== null && $title !== '' && !preg_match('/<h1[\s>]/i', $rawHtml)) {
            $rawHtml = '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</h1>\n" . $rawHtml;
        }
        $rawText = $contentNode ? trim($contentNode->textContent) : '';

        return [
            'title' => $title,
            'raw_html' => $rawHtml,
            'raw_text' => $rawText,
        ];
    }
}
