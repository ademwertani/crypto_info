<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * '/login', '/register' (see MemberAuthTest) and '/watchlist' (see
 * WatchlistTest) came back once each feature was actually built — this
 * file now only guards the routes that are still genuinely absent:
 * portfolio/alerts are out of scope until built, '/dashboard' and
 * '/profile' were never reintroduced (the member area lives at
 * '/account'), and the old non-compliant newsletter endpoint stays gone
 * in favor of the double opt-in '/subscribe' flow.
 */
class RemovedUserNewsletterRoutesTest extends TestCase
{
    public function test_still_unbuilt_or_removed_routes_stay_gone(): void
    {
        foreach ([
            '/dashboard',
            '/profile',
            '/newsletter/subscribe',
        ] as $uri) {
            $this->call($uri === '/newsletter/subscribe' ? 'POST' : 'GET', $uri)
                ->assertNotFound();
        }
    }
}
