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
    public const ALLOWED_TAGS = [
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'p', 'figure', 'img', 'figcaption',
        'ul', 'ol', 'li', 'blockquote',
        'strong', 'em', 'b', 'i',
        'a', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'br',
    ];

    /** Tagovi koji se uklanjaju u potpunosti (ne unwrap) – sadržaj ne sme da uđe u output */
    private const REMOVE_ENTIRELY_TAGS = ['script', 'style', 'noscript'];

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

    public static function sanitize(string $html): string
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
        $allowed = array_fill_keys(self::ALLOWED_TAGS, true);
        // Čisti samo decu body-ja – nikad ne unwrap-uj body (inace body nestane i vrati se prazno)
        $children = [];
        foreach ($body->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                self::unwrapNonWhitelistRecursive($child, $allowed);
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

    private static function unwrapNonWhitelistRecursive(DOMNode $node, array $allowed): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child->nodeType === XML_ELEMENT_NODE) {
                self::unwrapNonWhitelistRecursive($child, $allowed);
            }
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        $tag = strtolower($node->nodeName);
        if (isset($allowed[$tag])) {
            if ($node instanceof DOMElement) {
                self::sanitizeAllowedElement($node, $tag);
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

    private static function sanitizeAllowedElement(DOMElement $el, string $tag): void
    {
        if ($tag === 'a') {
            $href = $el->getAttribute('href');
            if ($href !== '' && !preg_match('#^https?://#i', trim($href))) {
                $el->removeAttribute('href');
            }
            foreach (['target', 'rel', 'class', 'id'] as $attr) {
                $el->removeAttribute($attr);
            }
            return;
        }
        if ($tag === 'img') {
            foreach (['srcset', 'sizes', 'loading', 'decoding', 'class', 'id', 'data-src', 'fetchpriority'] as $attr) {
                $el->removeAttribute($attr);
            }
            return;
        }
        $keep = ['href', 'src', 'alt'];
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (!in_array(strtolower($attr->name), $keep, true)) {
                $el->removeAttribute($attr->name);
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
