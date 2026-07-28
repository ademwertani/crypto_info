<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\Watchlist;

/**
 * WatchlistController already scopes every query to the acting member's own
 * `member_id` (see store/destroy/reorder), so this ownership check is
 * defense-in-depth rather than a fix for a live gap — it exists so the rule
 * is enforced in one declared place instead of only implicitly, via query
 * scoping, everywhere the model is touched.
 */
class WatchlistPolicy
{
    public function create(Member $member): bool
    {
        return true;
    }

    public function update(Member $member, Watchlist $watchlist): bool
    {
        return $member->id === $watchlist->member_id;
    }

    public function delete(Member $member, Watchlist $watchlist): bool
    {
        return $member->id === $watchlist->member_id;
    }
}
