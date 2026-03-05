<?php

namespace BlogScraper;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Strips all tags except a whitelist; unwraps/removes scripts, divs, etc.
 * Output: clean HTML suitable for article body.
 */
class HtmlSanitizer
{
    public const DEFAULT_ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'figure', 'img', 'figcaption',
        'ul', 'ol', 'li', 'blockquote',
        'strong', 'em', 'b', 'i',
        'a', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'br',
    ];

    /** Tagovi koji se uklanjaju u potpunosti (ne unwrap) – sadržaj ne sme da uđe u output */
    private const REMOVE_ENTIRELY_TAGS = ['script', 'style', 'noscript'];

    private array $allowedTags;
    private array $blockedTags;
    private array $blockedSelectors = [];
    private array $allowedAttributes = [];

    public function __construct(array $config = [])
    {
        // Allowed tags from config or default
        $allowed = $config['allowed_html_tags'] ?? [];
        // Always merge with defaults: h1,h2,h3,p,img,a,strong,em
        $defaults = ['h1', 'h2', 'h3', 'p', 'img', 'a', 'strong', 'em'];
        $allAllowed = !empty($allowed) 
            ? array_unique(array_merge($defaults, array_map('strtolower', $allowed)))
            : $defaults;
        $this->allowedTags = array_fill_keys($allAllowed, true);

        // Blocked tags/selectors (will be removed entirely)
        // Can be simple tags (script) or HTML selectors (<div class="ads">)
        $blocked = $config['blocked_html_tags'] ?? [];
        $this->blockedTags = [];
        $this->blockedSelectors = [];
        foreach ($blocked as $item) {
            $item = trim($item);
            if (empty($item)) continue;
            // If it looks like HTML selector (contains < or class= or id=), store as selector
            if (preg_match('/[<>]/', $item) || preg_match('/\b(class|id|data-\w+)=/', $item)) {
                $this->blockedSelectors[] = $item;
            } else {
                // Simple tag name
                $this->blockedTags[] = strtolower($item);
            }
        }
    }

    /** Da li tekst izgleda kao JavaScript (ostaci nakon unwrap-a scripta). */
    private static function isScriptLikeText(string $text): bool
    {
        $t = trim($text);
        if ($t === '') {
            return false;
        }
        return preg_match('/\b(addEventListener|setInterval|clearInterval|renderCarousel|autoRotate)\s*\(/', $t) === 1
            || preg_match('/\bnav\.forEach\s*\(/', $t) === 1;
    }

    /** Uklanja iz body-ja sve tekst nodove koji sadrže script-like sadržaj. */
    private static function removeScriptLikeTextNodes(DOMNode $node): void
    {
        $list = [];
        foreach ($node->childNodes as $child) {
            $list[] = $child;
        }
        foreach ($list as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                if (self::isScriptLikeText($child->textContent)) {
                    $node->removeChild($child);
                }
            } else {
                if ($child->nodeType === XML_ELEMENT_NODE) {
                    self::removeScriptLikeTextNodes($child);
                }
            }
        }
    }

    public static function sanitize(string $html, array $config = []): string
    {
        $sanitizer = new self($config);
        return $sanitizer->sanitizeHtml($html);
    }

    private function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>');
        libxml_clear_errors();
        $body = $dom->getElementsByTagName('body')->item(0);
        if (!$body) {
            return '';
        }
        
        // First, remove elements matching blocked selectors
        if (!empty($this->blockedSelectors)) {
            $xpath = new DOMXPath($dom);
            foreach ($this->blockedSelectors as $selector) {
                $this->removeBySelector($body, $selector, $xpath);
            }
        }
        
        // Čisti samo decu body-ja – nikad ne unwrap-uj body (inace body nestane i vrati se prazno)
        $children = [];
        foreach ($body->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $this->unwrapNonWhitelistRecursive($child, $this->allowedTags);
            }
        }
        self::removeScriptLikeTextNodes($body);
        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        $out = self::normalizeUrls($out);
        return $out;
    }

    private function unwrapNonWhitelistRecursive(DOMNode $node, array $allowed): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                $this->unwrapNonWhitelistRecursive($child, $allowed);
            }
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        $tag = strtolower($node->nodeName);
        
        // Check if tag is blocked
        if (in_array($tag, $this->blockedTags, true)) {
            $parent = $node->parentNode;
            if ($parent) {
                $parent->removeChild($node);
            }
            return;
        }

        if (isset($allowed[$tag])) {
            if ($node instanceof DOMElement) {
                $this->sanitizeAllowedElement($node, $tag);
            }
            return;
        }
        $parent = $node->parentNode;
        if (!$parent) {
            return;
        }
        // script, style, noscript: ukloni ceo element (sadržaj ne sme u output)
        if (in_array($tag, self::REMOVE_ENTIRELY_TAGS, true)) {
            $parent->removeChild($node);
            return;
        }
        // div.stream-item.stream-item-above-post-content – ukloni ceo blok i sadržaj
        if ($tag === 'div' && $node instanceof DOMElement) {
            $cls = $node->getAttribute('class') ?? '';
            if (strpos($cls, 'stream-item-above-post-content') !== false) {
                $parent->removeChild($node);
                return;
            }
        }
        while ($node->firstChild) {
            $parent->insertBefore($node->firstChild, $node);
        }
        $parent->removeChild($node);
    }

    private function sanitizeAllowedElement(DOMElement $el, string $tag): void
    {
        // Special handling for links
        if ($tag === 'a') {
            $href = $el->getAttribute('href');
            if ($href !== '' && !preg_match('#^https?://#i', trim($href))) {
                $el->removeAttribute('href');
            }
        }
        
        // Remove all attributes that are not in allowed list
        $allowedAttrs = $this->allowedAttributes;
        foreach (iterator_to_array($el->attributes) as $attr) {
            $attrName = strtolower($attr->name);
            if (!in_array($attrName, $allowedAttrs, true)) {
                $el->removeAttribute($attr->name);
            }
        }
    }

    private function removeBySelector(DOMNode $context, string $selector, DOMXPath $xpath): void
    {
        // Parse selector like: <div class="ads"> or <div id="sidebar"> or <script>
        if (preg_match('/^<(\w+)([^>]*)>$/', $selector, $matches)) {
            $tagName = strtolower($matches[1]);
            $attrs = $matches[2] ?? '';
            
            // Build XPath query
            $query = "//{$tagName}";
            $conditions = [];
            
            if (preg_match('/class=["\']([^"\']+)["\']/', $attrs, $classMatch)) {
                $classes = explode(' ', $classMatch[1]);
                foreach ($classes as $cls) {
                    $cls = trim($cls);
                    if ($cls) {
                        $conditions[] = "contains(concat(' ', normalize-space(@class), ' '), ' {$cls} ')";
                    }
                }
            }
            
            if (preg_match('/id=["\']([^"\']+)["\']/', $attrs, $idMatch)) {
                $conditions[] = "@id = '{$idMatch[1]}'";
            }
            
            if (preg_match_all('/data-(\w+)=["\']([^"\']+)["\']/', $attrs, $dataMatches, PREG_SET_ORDER)) {
                foreach ($dataMatches as $dataMatch) {
                    $attrName = $dataMatch[1];
                    $attrValue = $dataMatch[2];
                    $conditions[] = "@data-{$attrName} = '{$attrValue}'";
                }
            }
            
            if (!empty($conditions)) {
                $query .= '[' . implode(' and ', $conditions) . ']';
            }
            
            $nodes = $xpath->query($query, $context);
            foreach ($nodes as $node) {
                if ($node->parentNode) {
                    $node->parentNode->removeChild($node);
                }
            }
        }
    }

    private static function normalizeUrls(string $html): string
    {
        $html = preg_replace_callback('#<img([^>]*)\s+src=(["\'])([^"\']*)\2#i', static function ($m) {
            $src = $m[3];
            if (strpos($src, '//') === 0) {
                $src = 'https:' . $src;
            }
            return '<img' . $m[1] . ' src=' . $m[2] . $src . $m[2];
        }, $html);
        return $html;
    }
}
