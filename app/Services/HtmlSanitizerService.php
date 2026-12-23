<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strict allowlist HTML sanitizer for Website CMS, Legal Pages, and Blog rich text.
 * Removes scripts, styles, event handlers, iframes, and unsafe URI schemes.
 */
final class HtmlSanitizerService
{
    /** @var array<int, string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'h1', 'h2', 'h3', 'h4', 'h5',
        'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'blockquote', 'code', 'pre',
        'a', 'img', 'hr', 'div', 'span',
    ];

    /** @var array<string, array<int, string>> */
    private const ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'div' => ['id', 'class'],
        'span' => ['class'],
        'h2' => ['id'],
        'h3' => ['id'],
        'p' => ['class'],
    ];

    /** @var array<int, string> */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'textarea', 'select', 'button'];

    public static function sanitize(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        // Remove null bytes and strip obvious script blocks upfront
        $raw = str_replace("\0", '', $raw);
        if (!class_exists(DOMDocument::class)) {
            return nl2br(Sanitizer::escape(strip_tags($raw)));
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="cz-root">' . $raw . '</div></body></html>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('cz-root');
        if (!$root instanceof DOMElement) {
            return '';
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }
        return trim($out);
    }

    private static function cleanNode(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $c) {
            $children[] = $c;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);
                continue;
            }
            if (!($node instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $parent->removeChild($node);
                continue;
            }

            // Recurse first so nested elements are cleaned before any unwrap
            self::cleanNode($node);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($node->firstChild !== null) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            // Strip unsafe attributes and normalize links/images
            $allowedAttrs = self::ALLOWED_ATTRS[$tag] ?? [];
            $toRemove = [];
            foreach ($node->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowedAttrs, true)) {
                    $toRemove[] = $attr->nodeName;
                }
            }
            foreach ($toRemove as $attrName) {
                $node->removeAttribute($attrName);
            }

            if ($tag === 'a') {
                $href = trim($node->getAttribute('href'));
                if ($href !== '' && str_starts_with($href, '/')) {
                    // Relative internal path: prevent protocol-relative //evil.com
                    if (str_starts_with($href, '//')) {
                        $node->removeAttribute('href');
                    }
                } else {
                    $safe = $href !== '' ? Sanitizer::safeUrl($href) : null;
                    if ($safe === null) {
                        $node->removeAttribute('href');
                    } else {
                        $node->setAttribute('href', $safe);
                        $node->setAttribute('target', '_blank');
                        $node->setAttribute('rel', 'noopener noreferrer');
                    }
                }
                if ($node->getAttribute('target') === '_blank') {
                    $node->setAttribute('rel', 'noopener noreferrer');
                }
            }

            if ($tag === 'img') {
                $src = trim($node->getAttribute('src'));
                if (str_starts_with($src, '/uploads/') && !str_contains($src, '..')) {
                    // Valid internal upload path
                } else {
                    $safeSrc = Sanitizer::safeUrl($src);
                    if ($safeSrc === null) {
                        $parent->removeChild($node);
                        continue;
                    }
                    $node->setAttribute('src', $safeSrc);
                }
            }
        }
    }
}
