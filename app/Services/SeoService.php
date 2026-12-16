<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Cryptocurrency;
use App\Models\MoneyPage;
use App\Models\News;
use App\Models\NewsPost;
use Illuminate\Support\Collection;

class SeoService
{
    public string $title = '';

    public string $description = '';

    public ?string $canonical = null;

    public ?string $image = null;

    public string $og_type = 'website';

    public string $robots = 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1';

    public ?string $locale = null;

    public array $alternateLanguages = [];

    public array $jsonld = [];

    public ?string $breadcrumbLabel = null;

    /** @var array{label: string, url: string}|null */
    public ?array $breadcrumbParent = null;

    /**
     * Who publishes the site. The profiles of sameAs come from the .env file:
     * only list accounts that really are ours.
     *
     * @return array<string, mixed>
     */
    public static function organization(): array
    {
        $email = config('services.organization.email');

        return array_filter([
            '@type' => 'Organization',
            '@id' => url('/#organization'),
            'name' => 'CryptoInfo',
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => url('/images/og-default.svg')],
            'description' => 'CryptoInfo publishes live cryptocurrency prices, market data, news and beginner guides, free of charge.',
            'email' => $email,
            'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => $email, 'url' => route('pages.contact')],
            'sameAs' => config('services.organization.same_as'),
        ]);
    }

    /** @param Collection<int, Cryptocurrency>|null $coins The coins at the top of the price table. */
    public static function forHome(?Collection $coins = null): self
    {
        $seo = new self;
        $seo->title = 'Live Cryptocurrency Prices, Market Cap & Volume | CryptoInfo';
        $seo->description = 'Track real-time Bitcoin, Ethereum and 250+ crypto prices, market cap, volume and 24h performance with live market data.';
        $seo->canonical = url('/');
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => url('/'),
            'en' => url('/'),
            'fr' => url('/lang/fr'),
            'ar' => url('/lang/ar'),
            'es' => url('/lang/es'),
            'de' => url('/lang/de'),
            'pt' => url('/lang/pt'),
        ];
        $seo->jsonld = ['@context' => 'https://schema.org', '@graph' => array_values(array_filter([
            self::organization(),
            [
                '@type' => 'WebSite',
                '@id' => url('/#website'),
                'name' => 'CryptoInfo',
                'url' => url('/'),
                'description' => $seo->description,
                'publisher' => ['@id' => url('/#organization')],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => url('/?search={search_term_string}'),
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type' => 'CollectionPage',
                '@id' => url('/#webpage'),
                'name' => $seo->title,
                'url' => url('/'),
                'inLanguage' => $seo->locale,
                'isPartOf' => ['@id' => url('/#website')],
                'about' => ['@id' => url('/#service')],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => url('/#service'),
                'name' => 'CryptoInfo',
                'url' => url('/'),
                'description' => 'Live cryptocurrency prices, rankings, comparisons, news and guides.',
                'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'Any',
                'isAccessibleForFree' => true,
                'offers' => ['@type' => 'Offer', 'price' => 0, 'priceCurrency' => 'USD'],
                'provider' => ['@id' => url('/#organization')],
            ],
            $coins?->isNotEmpty() ? [
                '@type' => 'ItemList',
                'name' => 'Largest cryptocurrencies by market cap',
                'itemListOrder' => 'https://schema.org/ItemListOrderDescending',
                'itemListElement' => $coins->values()->map(fn (Cryptocurrency $coin, int $i): array => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'name' => $coin->name, 'url' => route('crypto.show', $coin->slug),
                ])->all(),
            ] : null,
        ]))];

        return $seo;
    }

    public static function forCoin(Cryptocurrency $coin): self
    {
        $price = number_format((float) $coin->current_price, 2);
        $change = number_format((float) $coin->price_change_percentage_24h_in_currency, 2);
        $dir = $change >= 0 ? 'up' : 'down';

        $seo = new self;
        $seo->title = "{$coin->name} ({$coin->symbol}) Price: \${$price} | CryptoInfo";
        $seo->description = "{$coin->name} price is \${$price} today, {$dir} {$change}% in the last 24h. View market cap, volume, supply and historical data.";
        $seo->canonical = route('crypto.show', $coin->slug);
        $seo->image = $coin->image_url ?: url('/images/og-default.svg');
        $seo->og_type = 'article';
        $seo->breadcrumbLabel = $coin->name;
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'FinancialProduct',
            'name' => $coin->name,
            'description' => $seo->description,
            'image' => $seo->image,
            'url' => $seo->canonical,
            'offers' => [
                '@type' => 'Offer',
                'price' => (float) $coin->current_price,
                'priceCurrency' => 'USD',
            ],
        ];

        return $seo;
    }

    public static function forNews(News $article): self
    {
        // Canonical intentionally stays the homepage: this targets the
        // RSS-aggregated News model, which has no public route of its own
        // (see App\Models\News). Do not point this at news.show — that
        // route now serves the separate, independent NewsPost module.
        $seo = new self;
        $seo->title = $article->title.' | CryptoInfo';
        $seo->description = $article->ai_summary ?? $article->summary ?? substr($article->title, 0, 160);
        $seo->canonical = url('/');
        $seo->image = $article->image_url ?: url('/images/og-default.svg');
        $seo->og_type = 'article';
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->title,
            'description' => $seo->description,
            'image' => $seo->image,
            'url' => $seo->canonical,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => optional($article->updated_at)->toIso8601String(),
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'CryptoInfo',
                'url' => url('/'),
            ],
        ];

        return $seo;
    }

    public static function forMarket(string $type): self
    {
        $labels = [
            'gainers' => ['Top Crypto Gainers Today', 'Cryptocurrencies with the biggest price increase in the last 24 hours.'],
            'losers' => ['Top Crypto Losers Today',  'Cryptocurrencies with the biggest price drop in the last 24 hours.'],
            'trending' => ['Trending Cryptocurrencies', 'Most traded cryptocurrencies by volume in the last 24 hours.'],
        ];

        [$title, $desc] = $labels[$type] ?? ['Market', ''];
        $seo = new self;
        $seo->title = $title.' | CryptoInfo';
        $seo->description = $desc;
        $seo->canonical = url("/{$type}");
        $seo->breadcrumbLabel = $title;
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forBlogIndex(): self
    {
        $seo = new self;
        $seo->title = 'Crypto Guides & Articles | CryptoInfo';
        $seo->description = 'Beginner-friendly guides on cryptocurrency: how markets work, wallet security, stablecoins and how to read market data. Informational only, not financial advice.';
        $seo->canonical = route('blog.index');
        $seo->breadcrumbLabel = 'Blog';
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forArticle(Article $article): self
    {
        $seo = new self;
        $seo->title = ($article->meta_title ?: $article->title).' | CryptoInfo';
        $seo->description = $article->meta_description ?: $article->excerpt ?: substr($article->title, 0, 160);
        $seo->canonical = route('blog.show', $article->slug);
        $seo->image = $article->cover_image_url ?: url('/images/og-default.svg');
        $seo->og_type = 'article';
        $seo->breadcrumbLabel = $article->title;
        $seo->breadcrumbParent = ['label' => 'Blog', 'url' => route('blog.index')];
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];

        $articleNode = [
            '@type' => 'Article',
            'headline' => $article->title,
            'description' => $seo->description,
            'image' => $seo->image,
            'url' => $seo->canonical,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => optional($article->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $article->author_name,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'CryptoInfo',
                'url' => url('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => url('/images/og-default.svg'),
                ],
            ],
        ];

        // Same @graph-folding pattern as forMoneyPage() — only reach for it
        // when there's a FAQ to fold in, so every other page type keeps the
        // simpler flat shape.
        $seo->jsonld = self::withOptionalFaqGraph($articleNode, $article->faq ?? []);

        return $seo;
    }

    public static function forNewsIndex(): self
    {
        $seo = new self;
        $seo->title = 'Crypto News | CryptoInfo';
        $seo->description = 'The latest cryptocurrency news: market moves, project updates and industry developments.';
        $seo->canonical = route('news.index');
        $seo->breadcrumbLabel = 'News';
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forNewsArticle(NewsPost $newsPost): self
    {
        $seo = new self;
        $seo->title = ($newsPost->meta_title ?: $newsPost->title).' | CryptoInfo';
        $seo->description = $newsPost->meta_description ?: $newsPost->excerpt ?: substr($newsPost->title, 0, 160);
        $seo->canonical = route('news.show', $newsPost->slug);
        $seo->image = url('/images/og-default.svg');
        $seo->og_type = 'article';
        $seo->breadcrumbLabel = $newsPost->title;
        $seo->breadcrumbParent = ['label' => 'News', 'url' => route('news.index')];
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];

        $articleNode = [
            '@type' => 'NewsArticle',
            'headline' => $newsPost->title,
            'description' => $seo->description,
            'image' => $seo->image,
            'url' => $seo->canonical,
            'datePublished' => $newsPost->published_at?->toIso8601String(),
            'dateModified' => optional($newsPost->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $newsPost->author_name ?: 'CryptoInfo Editorial Team',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'CryptoInfo',
                'url' => url('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => url('/images/og-default.svg'),
                ],
            ],
        ];

        // faq stays editor-only for NewsPost (see NewsPostGeneratorService)
        // but folds into the schema exactly like Article/MoneyPage whenever
        // one has actually been filled in by hand.
        $seo->jsonld = self::withOptionalFaqGraph($articleNode, $newsPost->faq ?? []);

        return $seo;
    }

    /**
     * Today's published posts only — a distinct title/description/canonical
     * from forNewsIndex() so the two never compete as near-duplicate pages.
     */
    public static function forNewsToday(): self
    {
        $seo = new self;
        $seo->title = "Today's Crypto News | CryptoInfo";
        $seo->description = 'Cryptocurrency news published today: the latest market moves, project updates and industry developments as they happen.';
        $seo->canonical = route('news.today');
        $seo->breadcrumbLabel = "Today's News";
        $seo->breadcrumbParent = ['label' => 'News', 'url' => route('news.index')];
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    /**
     * Canonical always points at the unfiltered archive regardless of any
     * category/month/year query string — same self-canonicalizing pattern
     * forBlogIndex()'s category filter already relies on, so filtered
     * combinations never compete with the base archive page for the same
     * intent (avoids the duplicate-title/duplicate-description trap).
     */
    public static function forNewsArchive(): self
    {
        $seo = new self;
        $seo->title = 'Crypto News Archive | CryptoInfo';
        $seo->description = 'Browse past cryptocurrency news by category, month and year.';
        $seo->canonical = route('news.archive');
        $seo->breadcrumbLabel = 'Archive';
        $seo->breadcrumbParent = ['label' => 'News', 'url' => route('news.index')];
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forGuidesIndex(): self
    {
        $seo = new self;
        $seo->title = 'Crypto Guides & Exchange Reviews | CryptoInfo';
        $seo->description = 'Practical, beginner-friendly guides on buying crypto, choosing an exchange or wallet, and honest platform reviews.';
        $seo->canonical = route('guides.index');
        $seo->breadcrumbLabel = 'Guides';
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forPlatformComparisonIndex(): self
    {
        $seo = new self;
        $seo->title = 'Compare Crypto Exchanges & Wallets | CryptoInfo';
        $seo->description = 'Side-by-side comparisons of the most popular crypto exchanges and wallets — KYC, card support and who each platform is best for.';
        $seo->canonical = route('platforms.compare');
        $seo->breadcrumbLabel = 'Compare Platforms';
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
        ];

        return $seo;
    }

    public static function forAdvertise(): self
    {
        $seo = new self;
        $seo->title = 'Advertise With CryptoInfo — Sponsored Articles, Banners & Press Releases';
        $seo->description = 'Reach a crypto-native audience with sponsored articles, banner placements and press release distribution on CryptoInfo. Get in touch for current rates.';
        $seo->canonical = route('advertise.show');
        $seo->breadcrumbLabel = 'Advertise';
        $seo->image = url('/images/og-default.svg');
        $seo->locale = app()->getLocale();
        $seo->alternateLanguages = [
            'x-default' => $seo->canonical,
            'en' => $seo->canonical,
        ];
        $seo->jsonld = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'serviceType' => 'Cryptocurrency media advertising',
            'name' => $seo->title,
            'description' => $seo->description,
            'url' => $seo->canonical,
            'areaServed' => 'Worldwide',
            'provider' => [
                '@type' => 'Organization',
                'name' => 'CryptoInfo',
                'url' => url('/'),
            ],
        ];

        return $seo;
    }

    /**
     * Money pages (guides, exchange reviews, "how to buy X"...). Reuses the
     * exact same title/description/canonical/og shape as forArticle(), and
     * folds an Article node plus an optional FAQPage node into a single
     * schema.org @graph so the layout's one <script type="application/
     * ld+json"> block (see layouts/app.blade.php) doesn't need to change.
     */
    public static function forMoneyPage(MoneyPage $page): self
    {
        $seo = new self;
        $seo->title = ($page->meta_title ?: $page->h1).' | CryptoInfo';
        $seo->description = $page->meta_description
            ?: substr(trim(strip_tags((string) $page->intro_html)), 0, 160);
        $seo->canonical = route('guides.show', $page->slug);
        $seo->image = url('/images/og-default.svg');
        $seo->og_type = 'article';
        $seo->breadcrumbLabel = $page->h1;
        $seo->locale = app()->getLocale();

        // Real per-URL hreflang when this guide has translated siblings
        // (see translation_group on the model) — every other page type in
        // this app only ever points alternates back at its own canonical.
        $siblings = $page->translationSiblings();

        if ($siblings->isNotEmpty()) {
            $seo->alternateLanguages = $siblings->push($page)
                ->mapWithKeys(fn (MoneyPage $p) => [$p->locale => route('guides.show', $p->slug)])
                ->all();
            $seo->alternateLanguages['x-default'] = $seo->alternateLanguages[$page->locale] ?? $seo->canonical;
        } else {
            $seo->alternateLanguages = [
                'x-default' => $seo->canonical,
                $page->locale => $seo->canonical,
            ];
        }

        $articleNode = [
            '@type' => 'Article',
            'headline' => $page->h1,
            'description' => $seo->description,
            'image' => $seo->image,
            'url' => $seo->canonical,
            'datePublished' => $page->published_at?->toIso8601String(),
            'dateModified' => optional($page->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Organization',
                'name' => $page->author ?: 'CryptoInfo Team',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'CryptoInfo',
                'url' => url('/'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => url('/images/og-default.svg'),
                ],
            ],
        ];

        $seo->jsonld = self::withOptionalFaqGraph($articleNode, $page->faq ?? []);

        return $seo;
    }

    /**
     * Folds an optional FAQPage node onto an Article/NewsArticle node via
     * schema.org's @graph — shared by forArticle(), forNewsArticle() and
     * forMoneyPage() so the three page types can never drift on how a FAQ
     * gets represented. Falls back to the flat single-node shape (no
     *
     * @graph wrapper) when there's no FAQ, matching every other page type.
     *
     * @param  array<string, mixed>  $node
     * @param  array<int, array{q?: string, a?: string}>  $faq
     * @return array<string, mixed>
     */
    private static function withOptionalFaqGraph(array $node, array $faq): array
    {
        $faqItems = collect($faq)
            ->filter(fn ($item) => filled($item['q'] ?? null) && filled($item['a'] ?? null));

        if ($faqItems->isEmpty()) {
            return ['@context' => 'https://schema.org'] + $node;
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                $node,
                [
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqItems
                        ->map(fn ($item) => [
                            '@type' => 'Question',
                            'name' => $item['q'],
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $item['a'],
                            ],
                        ])
                        ->values()
                        ->all(),
                ],
            ],
        ];
    }

    /**
     * Schema.org BreadcrumbList for this page, or null on the homepage
     * (Google recommends omitting breadcrumbs on the root page).
     */
    public function breadcrumbListJsonLd(): ?array
    {
        $current = $this->canonical ?? url()->current();

        if ($current === url('/')) {
            return null;
        }

        $label = $this->breadcrumbLabel ?? trim(explode('|', $this->title)[0]);

        $items = [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ];

        if ($this->breadcrumbParent) {
            $items[] = [
                '@type' => 'ListItem', 'position' => 2,
                'name' => $this->breadcrumbParent['label'], 'item' => $this->breadcrumbParent['url'],
            ];
        }

        $items[] = [
            '@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $label, 'item' => $current,
        ];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }
}
