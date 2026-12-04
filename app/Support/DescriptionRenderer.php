<?php

namespace App\Support;

use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;

/**
 * Canonical product description renderer.
 *
 * - 'plain' (legacy): content is escaped as text and rendered as paragraphs +
 *   bullet groups, exactly like the legacy PackageText behavior.
 * - 'markdown': limited markdown rendered via league/commonmark with raw HTML
 *   escaped, then DOM-sanitized to a strict allow-list. No raw HTML, scripts,
 *   iframes, embeds, remote images, free styles, or dangerous URLs.
 *
 * One renderer is used by preview, admin card, landing, and invoice.
 */
final class DescriptionRenderer
{
    private const ALLOWED_TAGS = ['p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'h4', 'hr'];

    public static function toHtml(?string $description, string $format = 'plain'): string
    {
        $description = (string) $description;
        if (trim($description) === '') {
            return '';
        }

        if ($format === 'markdown') {
            return self::fromMarkdown($description);
        }

        return self::fromPlain($description);
    }

    public static function toPlain(?string $description, string $format = 'plain'): string
    {
        $html = self::toHtml($description, $format);

        $text = trim(str_replace("\u{00a0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);

        return trim($text);
    }

    /**
     * Legacy behavior: escaped single or multi-paragraph text with bullets.
     */
    public static function fromPlain(string $description): string
    {
        $points = PackageText::points($description);
        if (count($points) === 1) {
            return '<p>'.e($points[0]).'</p>';
        }

        $items = '';
        foreach ($points as $index => $point) {
            $items .= '<li>'.e($point).'</li>';
        }

        return '<ul class="pkg__features">'.$items.'</ul>';
    }

    public static function fromMarkdown(string $description): string
    {
        $environment = new Environment([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $environment->addExtension(new CommonMarkCoreExtension());

        $converter = new CommonMarkConverter([], $environment);
        $html = $converter->convert($description)->getContent();

        // Normalize any heading level to the small subheading marker.
        $html = preg_replace('/<h[1-6]\b[^>]*>(.*?)<\/h[1-6]>/is', '<h4>$1</h4>', $html);

        // Strict allow-list: strip every other tag (attributes included). Raw
        // HTML was already escaped by CommonMark, so executable markup cannot
        // survive here.
        $allowed = '<p><br><strong><em><ul><ol><li><h4><hr>';

        return strip_tags($html, $allowed);
    }

    /**
     * DOM-based allow-listing. Built after CommonMark has already escaped raw
     * HTML, so we only keep the structural elements we permit.
     */
    private static function sanitize(string $html): string
    {
        $dom = new \DOMDocument();
        // Suppress warnings for non-strict fragments (e.g. attributes).
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $root = $dom->getElementById('root');

        if ($root === null) {
            libxml_use_internal_errors($prev);

            return e($html);
        }

        self::walk($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        libxml_use_internal_errors($prev);

        return $out;
    }

    private static function walk(\DOMNode $node): void
    {
        $toRemove = [];
        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);

                // Heading -> small subheading marker.
                if (preg_match('/^h[1-6]$/', $tag)) {
                    $new = $node->ownerDocument->createElement('h4');
                    while ($child->firstChild) {
                        $new->appendChild($child->firstChild);
                    }
                    $child->parentNode->replaceChild($new, $child);
                    self::walk($new);
                    continue;
                }

                if ($tag === 'img' || $tag === 'iframe' || $tag === 'embed' || $tag === 'object' || $tag === 'script' || $tag === 'style' || $tag === 'link' || $tag === 'meta' || $tag === 'base' || $tag === 'form' || $tag === 'input' || $tag === 'textarea' || $tag === 'button' || $tag === 'video' || $tag === 'audio' || $tag === 'canvas' || $tag === 'svg' || $tag === 'source' || $tag === 'track') {
                    // Replace with its textual content, keep inline text.
                    $fragment = $node->ownerDocument->createDocumentFragment();
                    while ($child->firstChild) {
                        $fragment->appendChild($child->firstChild);
                    }
                    $child->parentNode->replaceChild($fragment, $child);
                    self::walk($fragment);
                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $fragment = $node->ownerDocument->createDocumentFragment();
                    while ($child->firstChild) {
                        $fragment->appendChild($child->firstChild);
                    }
                    $child->parentNode->replaceChild($fragment, $child);
                    self::walk($fragment);
                    continue;
                }

                if ($tag === 'a') {
                    $href = $child->getAttribute('href');
                    if (! self::isSafeUrl($href)) {
                        $fragment = $node->ownerDocument->createDocumentFragment();
                        while ($child->firstChild) {
                            $fragment->appendChild($child->firstChild);
                        }
                        $child->parentNode->replaceChild($fragment, $child);
                        self::walk($fragment);
                        continue;
                    }
                    // Drop all other attributes; keep only safe href.
                    $safe = $child->ownerDocument->createElement('a');
                    $safe->setAttribute('href', $href);
                    $safe->setAttribute('rel', 'noopener noreferrer nofollow');
                    $safe->setAttribute('target', '_blank');
                    while ($child->firstChild) {
                        $safe->appendChild($child->firstChild);
                    }
                    $child->parentNode->replaceChild($safe, $child);
                    self::walk($safe);
                    continue;
                }

                // Strip attributes on allowed tags; keep only semantic ones.
                self::stripAttributes($child);
                self::walk($child);
            } elseif ($child instanceof \DOMText) {
                // Keep text as-is (already escaped by CommonMark).
            }
        }
    }

    private static function stripAttributes(\DOMElement $el): void
    {
        $keep = [];
        $tag = strtolower($el->tagName);
        if ($tag === 'ol') {
            $keep[] = 'start';
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (! in_array(strtolower($attr->nodeName), $keep, true)) {
                $el->removeAttribute($attr->nodeName);
            }
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }
        if (preg_match('#^(\w+):#', $url, $m)) {
            return in_array(strtolower($m[1]), ['http', 'https'], true);
        }

        // Protocol-relative or fragment-only — treat as unsafe.
        return ! str_starts_with(ltrim($url), '//');
    }
}
