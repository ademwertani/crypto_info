<?php

return [

    // Free-plan cap — the upsell hook for a future "Pro" tier (unlimited
    // watchlist). No billing/tier system exists yet; this is just the
    // number enforced today. See WatchlistController::store().
    'free_limit' => (int) env('WATCHLIST_FREE_LIMIT', 10),

];
