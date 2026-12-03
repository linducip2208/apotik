<?php

namespace App\Support;

/**
 * Single HTML sanitizer for CMS/blog content.
 * Mirrors the BlogPost saving filter so CMS output stays consistent.
 */
class HtmlSanitizer
{
    public static function clean(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }

        $clean = preg_replace('#<script.*?>.*?</script>#is', '', $html);
        $clean = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean ?? '');
        $clean = preg_replace('/(href|src)\s*=\s*(["\']?)\s*javascript:[^"\']*\2/i', '$1=$2#$2', $clean ?? '');

        return strip_tags($clean ?? '', '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a><img><table><thead><tbody><tr><th><td><pre><code><hr>');
    }
}
