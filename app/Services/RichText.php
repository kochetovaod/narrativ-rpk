<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\HtmlString;

/**
 * Вывод текста из редактора. Обычный текст экранируется с сохранением переносов строк.
 * Текст с разметкой ограничивается допустимыми тегами без атрибутов, кроме безопасной ссылки.
 */
class RichText
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a', 'h3', 'h4', 'blockquote'];

    public static function render(?string $value): HtmlString
    {
        $value = trim((string) $value);
        if ($value === '') {
            return new HtmlString('');
        }
        if (! preg_match('~</?[a-z][a-z0-9]*(\s[^>]*)?/?>~i', $value)) {
            return new HtmlString(nl2br(e($value), false));
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div>'.$value.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);
        $html = '';
        foreach ($root ? iterator_to_array($root->childNodes) : [] as $child) {
            $html .= self::node($child);
        }

        return new HtmlString($html);
    }

    private static function node(DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return e($node->nodeValue);
        }
        if (! $node instanceof DOMElement) {
            return '';
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'template'], true)) {
            return '';
        }
        $inner = '';
        foreach (iterator_to_array($node->childNodes) as $child) {
            $inner .= self::node($child);
        }
        if (! in_array($tag, self::TAGS, true)) {
            return $inner;
        }
        if ($tag === 'br') {
            return '<br>';
        }
        $attributes = '';
        if ($tag === 'a') {
            $href = trim($node->getAttribute('href'));
            if (! preg_match('~^(https?://|mailto:|tel:|/|#)~i', $href)) {
                return $inner;
            }
            $attributes = ' href="'.e($href).'"';
            if (preg_match('~^https?://~i', $href)) {
                $attributes .= ' rel="noopener noreferrer"';
            }
        }

        return "<$tag$attributes>$inner</$tag>";
    }
}
