<?php

require_once __DIR__ . '/rich-text.php';

/** Safe HTML for Quill descriptions. Sanitizing is also available independently of rendering. */
class RichText
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'a', 'ol', 'ul', 'li', 'blockquote', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'pre', 'code', 'span', 'div'];
    private const DROP = ['script', 'style', 'link', 'meta', 'base', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'form', 'input', 'button', 'textarea', 'select'];

    public static function sanitize(string $html): string
    {
        if ($html === '') return '';
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $result = '';
        foreach ($document->getElementsByTagName('body')->item(0)->childNodes as $node) {
            $result .= self::node($node);
        }
        return rich_text_has_text($result, 'html') || str_contains($result, '<img ') ? $result : '';
    }

    public static function render(string $html, bool $shorten = false): string
    {
        $html = self::sanitize($html);
        if ($html === '') return '';
        static $sequence = 0;
        $id = 'rich-text-' . ++$sequence;
        $content = '<div class="rich-text-content" id="' . $id . '">' . $html . '</div>';
        if ($shorten) {
            $content .= '<button type="button" class="rich-text-toggle" aria-controls="' . $id . '" aria-expanded="false" hidden' .
                ' data-more-label="' . self::escape(t('common.show_more')) . '"' .
                ' data-less-label="' . self::escape(t('common.show_less')) . '">' .
                '<span>' . self::escape(t('common.show_more')) . '</span> ' .
                '<i class="ph ph-caret-down" aria-hidden="true"></i></button>';
        }
        // Content stays fully readable if JavaScript is unavailable.
        return '<div class="rich-text"' . ($shorten ? ' data-rich-text-preview' : '') . '>' . $content . '</div>';
    }

    private static function node(DOMNode $node): string
    {
        if ($node instanceof DOMText) return self::escape($node->textContent);
        if (!$node instanceof DOMElement) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, self::DROP, true)) return '';
        // Quill 2's editing-only list marker is not part of the description.
        if ($tag === 'span' && in_array('ql-ui', explode(' ', $node->getAttribute('class')), true)) return '';
        if ($tag === 'img') {
            $source = $node->getAttribute('src');
            $source = str_starts_with($source, 'data:') ? rich_text_image_source($source, 1048576) : self::url($source);
            if ($source === '' || str_starts_with(strtolower($source), 'mailto:') || str_starts_with($source, '#')) return '';
            return '<img src="' . self::escape($source) . '" alt="' . self::escape($node->getAttribute('alt')) . '">';
        }
        $children = '';
        foreach ($node->childNodes as $child) $children .= self::node($child);
        if (!in_array($tag, self::TAGS, true)) return $children;
        if ($tag === 'br') return '<br>';
        $attributes = '';
        if ($tag === 'a') {
            $href = self::url($node->getAttribute('href'));
            if ($href !== '') {
                $attributes .= ' href="' . self::escape($href) . '" rel="noopener noreferrer"';
                if ($node->getAttribute('target') === '_blank') $attributes .= ' target="_blank"';
            }
        }
        if ($tag === 'li' && in_array($node->getAttribute('data-list'), ['ordered', 'bullet', 'checked', 'unchecked'], true)) {
            $attributes .= ' data-list="' . $node->getAttribute('data-list') . '"';
        }
        $classes = [];
        foreach (preg_split('/\s+/', $node->getAttribute('class')) as $class) {
            if (preg_match('/^ql-(?:align-(?:center|right|justify)|direction-rtl|indent-[1-8]|size-(?:small|large|huge)|font-(?:serif|monospace)|syntax|code-block(?:-container)?)$/D', $class)) $classes[] = $class;
        }
        if ($classes) $attributes .= ' class="' . implode(' ', array_unique($classes)) . '"';
        $styles = [];
        foreach (explode(';', $node->getAttribute('style')) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) continue;
            [$property, $value] = array_map('trim', $parts);
            $property = strtolower($property);
            if (in_array($property, ['color', 'background-color'], true) &&
                preg_match('/^(?:#[a-f0-9]{3}(?:[a-f0-9]{3})?|[a-z]+|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/iD', $value)) {
                $styles[$property] = $property . ': ' . $value;
            }
        }
        if ($styles) $attributes .= ' style="' . self::escape(implode('; ', $styles)) . '"';
        return '<' . $tag . $attributes . '>' . $children . '</' . $tag . '>';
    }

    private static function url(string $value): string
    {
        $value = trim($value);
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return '';
        return preg_match('~^(?:https?://[^/]+|mailto:|/(?!/)|\#)~i', $value) ? $value : '';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
