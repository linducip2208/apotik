<?php

namespace App\Support;

/**
 * Sanitasi SVG yang diunggah (logo/brand) agar aman disajikan langsung.
 *
 * Menolak: XML tidak valid, root bukan <svg>, <script>, handler `on*`,
 * URL `javascript:`/`data:text/html`, elemen aktif (`foreignObject`,
 * `iframe`, `audio`, `video`, `animate` dengan href eksternal),
 * referensi eksternal (http/https) yang membocorkan referrer.
 * Mengembalikan string SVG bersih atau null bila tidak aman.
 */
class SvgSanitizer
{
    public static function clean(string $svg): ?string
    {
        if (strlen($svg) > 2 * 1024 * 1024) {
            return null;
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOENT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (! $ok) {
            return null;
        }

        $root = $doc->documentElement;
        if (! $root || strtolower($root->localName) !== 'svg') {
            return null;
        }

        $xp = new \DOMXPath($doc);

        // Elemen aktif/berisiko — hapus seluruhnya.
        foreach (['script', 'foreignobject', 'iframe', 'audio', 'video', 'handler', 'listener'] as $tag) {
            foreach (iterator_to_array($xp->query('//*[local-name()="' . $tag . '"]')) as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        /** @var \DOMElement $el */
        foreach ($xp->query('//*') as $el) {
            // Hapus atribut event handler (on* — termasuk varian case/whitespace).
            $drop = [];
            foreach ($el->attributes ?? [] as $attr) {
                $name = strtolower(preg_replace('/\s+/', '', $attr->nodeName));
                if (str_starts_with($name, 'on')) {
                    $drop[] = $attr->nodeName;
                }
            }
            foreach ($drop as $name) {
                $el->removeAttribute($name);
            }

            // Bersihkan URL berbahaya pada href/src/xlink:href/background.
            foreach (['href', 'src', 'xlink:href', 'background', 'action', 'formaction'] as $urlAttr) {
                if (! $el->hasAttribute($urlAttr)) {
                    continue;
                }
                $v = trim($el->getAttribute($urlAttr));
                $lower = strtolower(preg_replace('/[\s\x00-\x1F]+/', '', $v));
                if ($lower === ''
                    || str_starts_with($lower, 'javascript:')
                    || str_starts_with($lower, 'data:text/html')
                    || str_starts_with($lower, 'vbscript:')
                    || str_starts_with($lower, 'http://')
                    || str_starts_with($lower, 'https://')
                    || str_starts_with($lower, '//')) {
                    $el->removeAttribute($urlAttr);
                }
            }

            // Style: buang properti ekspresi/behavior/binding.
            if ($el->hasAttribute('style')) {
                $style = (string) $el->getAttribute('style');
                if (preg_match('/expression\s*\(|javascript\s*:|behaviour|behavior\s*:|-moz-binding|url\s*\(/i', $style)) {
                    $el->removeAttribute('style');
                }
            }
        }

        // Hapus <style> berisi url(/ekspresi.
        foreach (iterator_to_array($xp->query('//*[local-name()="style"]')) as $styleNode) {
            if (preg_match('/expression\s*\(|javascript\s*:|behaviour|behavior\s*:|-moz-binding|url\s*\(/i', $styleNode->textContent)) {
                $styleNode->parentNode?->removeChild($styleNode);
            }
        }

        $clean = $doc->saveXML($root);
        if (! $clean || strlen($clean) > 2 * 1024 * 1024) {
            return null;
        }

        return $clean;
    }
}
