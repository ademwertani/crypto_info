<?php

namespace App\Http\Controllers;

use App\Models\Cryptocurrency;
use App\Models\Watchlist;
use App\Services\SeoService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WatchlistController extends Controller
{
    /**
     * Same URL for everyone — a guest sees an engaging "create an account"
     * gate here rather than being redirected away, so the route stays
     * public (not behind auth:member) and the branch happens here instead.
     */
    public function index(Request $request): View
    {
        $seo = new SeoService;
        $seo->title = __('watchlist.title').' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        $member = $request->user('member');

        if (! $member) {
            return view('watchlist.guest', compact('seo'));
        }

        // Two queries total (this + the eager load), never one per row.
        $items = $member->watchlist()->with('cryptocurrency')->get();

        return view('watchlist.index', [
            'seo' => $seo,
            'items' => $items,
            'freeLimit' => (int) config('watchlist.free_limit'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $member = $request->user('member');

        Gate::forUser($member)->authorize('create', Watchlist::class);

        $validated = $request->validate([
            'crypto_id' => ['required', 'integer', Rule::exists('cryptocurrencies', 'id')],
        ]);

        $limit = (int) config('watchlist.free_limit');
        $count = Watchlist::where('member_id', $member->id)->count();

        if ($count >= $limit) {
            return response()->json([
                'message' => __('watchlist.limit_reached', ['limit' => $limit]),
            ], 422);
        }

        $alreadyAdded = Watchlist::where('member_id', $member->id)
            ->where('crypto_id', $validated['crypto_id'])
            ->exists();

        if ($alreadyAdded) {
            return response()->json(['message' => __('watchlist.already_added')]);
        }

        $nextPosition = (Watchlist::where('member_id', $member->id)->max('position') ?? -1) + 1;

        try {
            Watchlist::create([
                'member_id' => $member->id,
                'crypto_id' => $validated['crypto_id'],
                'position' => $nextPosition,
            ]);
        } catch (QueryException $e) {
            // Concurrent double-click race past the exists() check above —
            // the unique(member_id, crypto_id) constraint already caught it,
            // so this is a success from the caller's point of view.
            if (! str_contains($e->getMessage(), 'watchlists_member_id_crypto_id_unique')) {
                throw $e;
            }
        }

        return response()->json(['message' => __('watchlist.added')], 201);
    }

    public function destroy(Request $request, Cryptocurrency $crypto): JsonResponse
    {
        $member = $request->user('member');

        $item = Watchlist::where('member_id', $member->id)
            ->where('crypto_id', $crypto->id)
            ->first();

        // Idempotent either way — nothing to remove is still a "success"
        // from the caller's point of view, same as the previous bulk
        // ->delete() (which silently matched zero rows in that case too).
        if ($item) {
            Gate::forUser($member)->authorize('delete', $item);
            $item->delete();
        }

        return response()->json(['message' => __('watchlist.removed')]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $member = $request->user('member');

        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        // One batched SELECT, not one per loop iteration — never query in a
        // loop over multiple rows (see CLAUDE.md conventions).
        $items = Watchlist::where('member_id', $member->id)
            ->whereIn('crypto_id', $validated['order'])
            ->get()
            ->keyBy('crypto_id');

        DB::transaction(function () use ($member, $validated, $items) {
            foreach ($validated['order'] as $index => $cryptoId) {
                $item = $items->get($cryptoId);

                // A foreign/missing crypto_id in the payload is silently
                // skipped — same outcome as the previous scoped bulk
                // ->update(), which also matched zero rows in that case.
                // can() (non-throwing) so one bad id can't abort the loop.
                if (! $item || ! $member->can('update', $item)) {
                    continue;
                }

                $item->update(['position' => $index]);
            }
        });

        return response()->json(['message' => __('watchlist.reordered')]);
    }
}
