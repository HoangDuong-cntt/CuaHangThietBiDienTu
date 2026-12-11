<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Lọc bỏ thẻ và thuộc tính HTML có nguy cơ XSS khi lưu hoặc hiển thị nội dung rich-text.
 */
class HtmlSanitizer
{
    /**
     * @var list<string>
     */
    private const DROP_CONTENT_TAGS = [
        'script',
        'style',
        'iframe',
        'frame',
        'frameset',
        'object',
        'embed',
        'applet',
        'svg',
        'math',
        'form',
        'input',
        'textarea',
        'select',
        'button',
        'meta',
        'link',
        'base',
        'noscript',
    ];

    /**
     * @var list<string>
     */
    private const ALLOWED_TAGS = [
        'p',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'ul',
        'ol',
        'li',
        'strong',
        'b',
        'em',
        'i',
        'u',
        's',
        'br',
        'hr',
        'blockquote',
        'code',
        'pre',
        'span',
        'div',
        'a',
    ];

    /**
     * Làm sạch chuỗi HTML theo whitelist thẻ an toàn, giữ nguyên văn bản thuần.
     */
    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        if (trim($html) === '') {
            return '';
        }

        if ($html === strip_tags($html)) {
            return $html;
        }

        $previousState = libxml_use_internal_errors(true);

        $doc = new DOMDocument('1.0', 'UTF-8');
        $loaded = $doc->loadHTML(
            '<?xml encoding="utf-8" ?><div data-sanitizer-root="1">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        if (! $loaded) {
            return e($html);
        }

        $root = null;
        foreach ($doc->getElementsByTagName('div') as $candidate) {
            if ($candidate->getAttribute('data-sanitizer-root') === '1') {
                $root = $candidate;
                break;
            }
        }

        if (! $root instanceof DOMElement) {
            return e($html);
        }

        self::sanitizeChildren($root);

        $result = '';
        foreach ($root->childNodes as $child) {
            $result .= $doc->saveHTML($child);
        }

        return trim($result);
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);

                continue;
            }

            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($node);

                continue;
            }

            self::sanitizeChildren($node);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                self::unwrapNode($parent, $node);

                continue;
            }

            self::sanitizeAttributes($node, $tag);
        }
    }

    private static function unwrapNode(DOMNode $parent, DOMElement $node): void
    {
        while ($node->firstChild !== null) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }

    private static function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $attrNames = [];
        foreach ($element->attributes as $attribute) {
            $attrNames[] = $attribute->nodeName;
        }

        if ($tag !== 'a') {
            foreach ($attrNames as $name) {
                $element->removeAttribute($name);
            }

            return;
        }

        $allowedAnchorAttrs = ['href', 'title', 'target', 'rel'];
        foreach ($attrNames as $name) {
            if (! in_array(strtolower($name), $allowedAnchorAttrs, true)) {
                $element->removeAttribute($name);
            }
        }

        if ($element->hasAttribute('href')) {
            $href = html_entity_decode(trim($element->getAttribute('href')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', $href) ?? '';
            if (! preg_match('/^(https?:\/\/|mailto:|tel:|\/|#)/i', $normalized)) {
                $element->removeAttribute('href');
            }
        }

        if (strtolower($element->getAttribute('target')) === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        } else {
            $element->removeAttribute('target');
        }
    }
}
