<?php

namespace App\Services;

class HtmlSanitizerService
{
    /**
     * Sanitize rich HTML content by removing dangerous tags (script, object, embed, form, etc.),
     * inline event handlers (on*), and javascript:/data:text/html URLs.
     */
    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $previousState = libxml_use_internal_errors(true);

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);

        $blockedTags = ['script', 'style', 'object', 'embed', 'applet', 'form', 'input', 'button', 'textarea', 'select', 'meta', 'link', 'base'];
        foreach ($blockedTags as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                $node?->parentNode?->removeChild($node);
            }
        }

        // Only allow iframes from trusted video providers (YouTube / Vimeo)
        $iframes = $dom->getElementsByTagName('iframe');
        for ($i = $iframes->length - 1; $i >= 0; $i--) {
            $iframe = $iframes->item($i);
            $src = $iframe?->getAttribute('src') ?? '';
            if (!preg_match('#^https://(www\.)?(youtube\.com|youtube-nocookie\.com|player\.vimeo\.com)/#i', $src)) {
                $iframe?->parentNode?->removeChild($iframe);
            }
        }

        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//*') as $el) {
            if (!$el instanceof \DOMElement || !$el->hasAttributes()) {
                continue;
            }
            $toRemove = [];
            foreach ($el->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $val = trim($attr->nodeValue ?? '');
                if (str_starts_with($name, 'on')) {
                    $toRemove[] = $attr->nodeName;
                    continue;
                }
                if (in_array($name, ['href', 'src', 'action', 'formaction', 'poster'], true)) {
                    $normalized = preg_replace('/\s+/', '', strtolower($val));
                    if (str_starts_with($normalized, 'javascript:') || str_starts_with($normalized, 'vbscript:') || str_starts_with($normalized, 'data:text/html')) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
            }
            foreach ($toRemove as $attrName) {
                $el->removeAttribute($attrName);
            }
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        $clean = '';
        if ($body) {
            foreach ($body->childNodes as $child) {
                $clean .= $dom->saveHTML($child);
            }
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previousState);

        return $clean;
    }
}
