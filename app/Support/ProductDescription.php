<?php

namespace App\Support;

class ProductDescription
{
    /**
     * Keep the formatting the shop can render and drop everything else.
     *
     * Allowed markup is paragraphs, line breaks, headings, emphasis, and lists.
     * Links, images, video, fonts, and other attributes are removed.
     */
    public static function clean(?string $html): ?string
    {
        if (! is_string($html)) {
            return null;
        }

        $withoutEmbedded = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $stripped = strip_tags($withoutEmbedded, '<p><br><h2><h3><h4><strong><b><em><i><u><ul><ol><li>');
        $stripped = preg_replace(
            '/<(\/?)(p|br|h2|h3|h4|strong|b|em|i|u|ul|ol|li)\b[^>]*>/i',
            '<$1$2>',
            $stripped,
        ) ?? '';

        $text = html_entity_decode(strip_tags($stripped), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        if (trim($text) === '') {
            return null;
        }

        return trim($stripped);
    }
}
