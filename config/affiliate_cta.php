<?php

/**
 * Structural knobs for the <x-affiliate-cta> coin-detail-page block.
 * Which exchanges are featured and in what order is controlled from
 * Filament (Platform::coin_cta_priority) — this file is only for the
 * engineering-level settings, tunable via .env without a code deploy
 * (just update .env and run `php artisan config:cache`).
 */
return [

    // Max exchanges shown in the CTA, regardless of how many qualify.
    'limit' => (int) env('AFFILIATE_CTA_LIMIT', 3),

    // How long the (small, rarely-changing) featured-exchange list is
    // cached for — same pattern as ClusterSiloService/SeoAuditor::cached().
    'cache_ttl' => (int) env('AFFILIATE_CTA_CACHE_TTL', 600),

];
