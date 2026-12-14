<?php

namespace App\Services\Support;

/**
 * Shared HTML-body internal-link parsing, used by both SeoAuditor (checks
 * that links resolve) and InternalLinkAuditor (builds the site-wide
 * internal-link graph to find orphan pages). Kept as one class so the
 * recognized route patterns can't drift between the two.
 */
class InternalLinkParser
{
    // Matches the slug constraint every dynamic content route in
    // routes/web.php actually enforces (crypto.show, guides.show, ...).
    public const SLUG_PATTERN = '/^[a-z0-9\-]+$/';

    // Recognizes the app's own internal content URLs inside body HTML, so
    // internal links can be resolved without any HTTP request.
    private const INTERNAL_LINK_PATTERNS = [
        'crypto' => '#^/currencies/([a-z0-9\-]+)/?$#',
        'crypto_seo_alias' => '#^/crypto/([a-z0-9\-]+)-price/?$#',
        'guides' => '#^/guides/([a-z0-9\-]+)/?$#',
        'blog' => '#^/blog/([a-z0-9\-]+)/?$#',
        'news' => '#^/news/([a-z0-9\-]+)/?$#',
    ];

    public static function parseHtml(string $html): \DOMDocument
    {
        libxml_use_internal_errors(true);
        $dom = new \DOMDocument;
        // XML prolog forces UTF-8 decoding without leaking a <meta> tag —
        // same technique as App\Models\MoneyPage::parseBody().
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="__root">'.$html.'</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        return $dom;
    }

    /** @return array<int, array{0: string, 1: string}> every recognized [type, slug] target linked from this HTML */
    public static function extractInternalTargets(string $html): array
    {
        if (trim($html) === '') {
            return [];
        }

        $targets = [];

        foreach (self::parseHtml($html)->getElementsByTagName('a') as $a) {
            $href = trim($a->getAttribute('href'));
            if ($href === '') {
                continue;
            }

            $target = self::resolveInternalTarget($href);
            if ($target !== null) {
                $targets[] = $target;
            }
        }

        return $targets;
    }

    /** @return array{0: string, 1: string}|null */
    public static function resolveInternalTarget(string $href): ?array
    {
        $path = $href;

        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            $linkHost = parse_url($href, PHP_URL_HOST);

            if ($linkHost === null || $linkHost !== $appHost) {
                return null;
            }

            $path = parse_url($href, PHP_URL_PATH) ?? '';
        } elseif (! str_starts_with($path, '/')) {
            return null; // mailto:, tel:, #anchor, javascript:, etc.
        }

        foreach (self::INTERNAL_LINK_PATTERNS as $key => $pattern) {
            if (preg_match($pattern, $path, $matches)) {
                $type = $key === 'crypto_seo_alias' ? 'crypto' : $key;

                return [$type, $matches[1]];
            }
        }

        return null;
    }
}
