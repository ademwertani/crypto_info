<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * AI-written HTML is printed unescaped ({!! !!}) on public pages, and what
 * the model writes is influenced by third-party feeds. Only plain
 * formatting tags survive here: no attributes, so no links, styles, event
 * handlers or images. Text inside any other tag is kept, the tag is not.
 */
class AiHtmlSanitizer
{
    private const INLINE = ['p', 'br', 'strong', 'em', 'b', 'i'];

    private const ARTICLE = ['h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'code', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];

    /** News posts: the prompt asks for paragraphs only. */
    public static function news(string $html): string
    {
        return self::sanitize($html, self::INLINE);
    }

    /** Long-form articles and guides: headings, lists and tables too. */
    public static function article(string $html): string
    {
        return self::sanitize($html, [...self::INLINE, ...self::ARTICLE]);
    }

    /** What a reader would see, as one line of plain text. */
    public static function toText(string $html): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+([.,;:!?%)])/u', '$1', (string) preg_replace('/\s+/u', ' ', $text)));
    }

    /** @param array<int, string> $tags */
    private static function sanitize(string $html, array $tags): string
    {
        $config = (new HtmlSanitizerConfig)
            ->defaultAction(HtmlSanitizerAction::Block)
            ->dropElement('script')
            ->dropElement('style')
            ->dropElement('iframe')
            ->dropElement('object')
            // The default limit of 20,000 characters would silently cut a
            // long article in the middle.
            ->withMaxInputLength(500_000);

        foreach ($tags as $tag) {
            $config = $config->allowElement($tag);
        }

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        // The sanitizer also encodes these. With no attributes left they
        // are harmless as text, and the stored HTML stays readable in the
        // admin editor.
        return trim(str_replace(
            ['&#039;', '&#34;', '&#43;', '&#61;', '&#64;', '&#96;'],
            ["'", '"', '+', '=', '@', '`'],
            $clean
        ));
    }
}
