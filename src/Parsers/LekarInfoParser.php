<?php

namespace BlogScraper\Parsers;

use DOMDocument;
use DOMXPath;

/**
 * Parser for lekarinfo.com category pages.
 * Structure: ul.posts-items > li.post-item, h2.post-title a, p.post-excerpt
 */
class LekarInfoParser extends AbstractSourceParser
{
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
        $seen = [];
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        // Primary: h2.post-title > a (title and link from category listing)
        $titleLinks = $xpath->query("//h2[contains(@class,'post-title')]/a");
        foreach ($titleLinks as $titleLink) {
            $href = trim($titleLink->getAttribute('href'));
            if (empty($href) || strpos($href, '#') === 0) {
                continue;
            }
            $url = $this->resolveUrl($href, $pageUrl);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $title = trim($titleLink->textContent);
            $articles[] = [
                'url' => $url,
                'title' => $title ?: 'Untitled',
                'excerpt' => null,
            ];
        }

        // Fallback: li.post-item with h2.post-title a + p.post-excerpt
        if (empty($articles)) {
            $containers = $xpath->query("//li[contains(@class,'post-item')]");
            foreach ($containers as $container) {
                $titleLink = $xpath->query(".//h2[contains(@class,'post-title')]//a", $container)->item(0);
                if (!$titleLink) {
                    $titleLink = $xpath->query(".//a[contains(@class,'post-thumb')]", $container)->item(0);
                }
                if (!$titleLink) {
                    continue;
                }
                $href = trim($titleLink->getAttribute('href'));
                if (empty($href)) {
                    continue;
                }
                $url = $this->resolveUrl($href, $pageUrl);
                $title = trim($titleLink->textContent);
                $excerptNode = $xpath->query(".//p[contains(@class,'post-excerpt')]", $container)->item(0);
                $excerpt = $excerptNode ? trim($excerptNode->textContent) : null;
                $articles[] = [
                    'url' => $url,
                    'title' => $title ?: 'Untitled',
                    'excerpt' => $excerpt,
                ];
            }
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

        $nextLink = $xpath->query("//a[contains(@class,'next') or contains(rel,'next')]")->item(0);
        if (!$nextLink) {
            $nextLink = $xpath->query("//*[contains(@class,'pagination')]//a[contains(@class,'next') or contains(text(),'›') or contains(text(),'»')]")->item(0);
        }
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
     * Fetch full article: title from h1, content = full HTML of div.entry-content or article.
     * Only <script> and <style> are stripped. Use "Očisti" in the UI to sanitize.
     */
    public function fetchArticleContent(string $url): array
    {
        $html = $this->fetchHtml($url);
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $title = $this->extractTitle($xpath);
        $contentNode = $this->findEntryContentNode($xpath);
        if (!$contentNode) {
            return ['title' => $title, 'raw_html' => '', 'raw_text' => ''];
        }

        $this->removeScriptAndStyle($xpath, $contentNode);
        $rawHtml = $dom->saveHTML($contentNode);
        if ($title !== null && $title !== '' && !preg_match('/<h1[\s>]/i', $rawHtml)) {
            $rawHtml = '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . "</h1>\n" . $rawHtml;
        }
        $rawText = trim(preg_replace('/\s+/', ' ', $contentNode->textContent ?? ''));

        return [
            'title' => $title,
            'raw_html' => $rawHtml,
            'raw_text' => $rawText,
        ];
    }

    private function extractTitle(DOMXPath $xpath): ?string
    {
        $titleNode = $xpath->query("//div[contains(@class,'entry-header')]//h1[contains(@class,'post-title') and contains(@class,'entry-title')]")->item(0)
            ?: $xpath->query("//h1[contains(@class,'post-title')] | //h1[contains(@class,'entry-title')]")->item(0)
            ?: $xpath->query("//h1")->item(0);
        return $titleNode ? trim($titleNode->textContent) : null;
    }

    private function removeScriptAndStyle(DOMXPath $xpath, \DOMNode $node): void
    {
        foreach (['script', 'style'] as $tag) {
            $list = $xpath->query(".//{$tag}", $node);
            for ($i = $list->length - 1; $i >= 0; $i--) {
                $n = $list->item($i);
                if ($n && $n->parentNode) {
                    $n->parentNode->removeChild($n);
                }
            }
        }
    }

    /** Prefer div.entry-content.entry.clearfix that contains wp-block; else article; else first entry-content div. */
    private function findEntryContentNode(DOMXPath $xpath): ?\DOMNode
    {
        $allEntry = $xpath->query("//div[contains(@class,'entry-content') and contains(@class,'entry') and contains(@class,'clearfix')]");
        foreach ($allEntry as $div) {
            if ($xpath->query(".//*[contains(@class,'wp-block-heading') or contains(@class,'wp-block-image')]", $div)->length > 0) {
                return $div;
            }
        }
        $article = $xpath->query("//article[@id='the-post']")->item(0) ?: $xpath->query("//article")->item(0);
        if ($article) {
            return $article;
        }
        return $allEntry->length > 0 ? $allEntry->item(0) : null;
    }
}
