<?php

/*
 * From publisher feed to /news: app:fetch-news imports the items of the
 * feeds below, news:generate writes our article from each one, and two
 * checks decide whether it may go online without a person (see
 * App\Services\NewsPipelineService).
 */

return [

    // Name shown on the site => public RSS 2.0 feed. CryptoPanic's old
    // /news/rss/ now serves its web app instead of XML, which is why it is
    // no longer here.
    'feeds' => [
        'CoinDesk' => 'https://www.coindesk.com/arc/outboundfeeds/rss/',
        'CoinTelegraph' => 'https://cointelegraph.com/rss',
    ],

    // true: an article that passes every quality check is published at once,
    // anything else waits as a draft in /admin. false: always a draft.
    'auto_publish' => (bool) env('NEWS_AUTO_PUBLISH', true),

    // A second, independent AI call that compares the article with its
    // source. Turning it off leaves only the deterministic checks.
    'ai_fact_check' => (bool) env('NEWS_AI_FACT_CHECK', true),

    // An item still waiting after this long is old news: it is skipped
    // instead of being published late. Also what stops months of backlog
    // from going online at once after an outage.
    'max_age_hours' => (int) env('NEWS_MAX_AGE_HOURS', 48),

    // Attempts per item before giving up on it.
    'max_attempts' => 3,

    // Headlines that are not a story of their own, or that announce price
    // predictions (which we never publish). They stay on /news as links.
    'exclude_titles' => [
        '/what happened in crypto/i',
        '/price (prediction|analysis)/i',
        '/\b(sponsored|press release|partner content)\b/i',
    ],

    // Below this many characters of source summary there is nothing to
    // write from except invention.
    'min_summary_length' => 40,

];
