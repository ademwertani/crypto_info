<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $member = $request->user('member');

        Gate::forUser($member)->authorize('view', $member);

        $subscriber = Subscriber::where('email', $member->email)->first();

        $seo = new SeoService;
        $seo->title = __('account.title').' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        return view('account.show', compact('member', 'subscriber', 'seo'));
    }

    /**
     * RGPD right-to-erasure. A bare Member row has no other data linked to
     * it yet (no watchlist/portfolio/alerts in this scope) so this is a
     * genuine hard delete, not a soft one — nothing legitimate to retain.
     * Deliberately does NOT touch any Subscriber row for the same email:
     * newsletter consent is a separate basis the member may still want,
     * with its own unsubscribe flow (see SubscriberController).
     */
    public function destroy(Request $request): RedirectResponse
    {
        $member = $request->user('member');

        Gate::forUser($member)->authorize('delete', $member);

        $request->validate([
            'password' => ['required', 'current_password:member'],
        ]);

        Auth::guard('member')->logout();

        $member->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('crypto.index')->with('account_deleted', true);
    }
}
