<?php

namespace App\Services;

use DOMDocument;

class SvgImage
{
    // Пользовательский SVG показывается только как изображение. Никогда не вставлять его в HTML как разметку.
    public static function valid(string $code): bool
    {
        if (strlen($code) > 60000 || preg_match('/<!DOCTYPE|<!ENTITY|<\?xml-stylesheet|@import/i', $code)) {
            return false;
        }
        $xml = new DOMDocument;
        if (! @$xml->loadXML($code, LIBXML_NONET) || $xml->documentElement->localName !== 'svg' || $xml->documentElement->namespaceURI !== 'http://www.w3.org/2000/svg') {
            return false;
        }
        foreach ($xml->getElementsByTagName('*') as $node) {
            if (in_array(strtolower($node->localName), ['script', 'foreignobject', 'iframe', 'object', 'embed', 'a', 'audio', 'video'], true)) {
                return false;
            }
            foreach ($node->attributes as $attr) {
                $name = strtolower($attr->localName);
                if (str_starts_with($name, 'on') || ($name === 'href' && ! str_starts_with($attr->value, '#'))
                    || ($name === 'attributename' && preg_match('/^on|href/i', $attr->value))) {
                    return false;
                }
            }
        }

        return true;
    }

    public static function url(string $code): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($code);
    }
}
