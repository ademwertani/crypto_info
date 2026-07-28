<?php

namespace App\Http\Controllers;

use App\Mail\SubscriberConfirmationMail;
use App\Models\Subscriber;
use App\Services\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriberController extends Controller
{
    /** Anything the public form reports outside this list collapses to 'other' — never trusted as free text. */
    private const SOURCES = ['footer', 'blog', 'news', 'guides'];

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // Honeypot: real visitors never see or fill this field (see
        // AdvertiseController for the same pattern). Silently pretend
        // success so a bot never learns it was detected.
        if (filled($request->input('hp_website'))) {
            return $this->respondSent($request);
        }

        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);

        $email = Str::lower($validated['email']);
        $locale = in_array(app()->getLocale(), Subscriber::LOCALES, true) ? app()->getLocale() : 'en';
        $source = in_array($request->input('source'), self::SOURCES, true) ? $request->input('source') : 'other';

        $subscriber = Subscriber::firstOrNew(['email' => $email]);

        if (! $subscriber->exists) {
            $subscriber->fill([
                'locale' => $locale,
                'source' => $source,
                'ip' => $request->ip(),
            ])->save();

            $this->sendConfirmation($subscriber);
        } elseif ($subscriber->status === 'unsubscribed') {
            // Re-opt-in: still requires a fresh confirmation click, never
            // silently reactivated (see Subscriber::restartOptIn).
            $subscriber->restartOptIn();
            $this->sendConfirmation($subscriber);
        } elseif ($subscriber->status === 'pending') {
            // Already mid opt-in — resend rather than create a duplicate row.
            $this->sendConfirmation($subscriber);
        }
        // status === 'confirmed': nothing to send. The response below stays
        // identical either way so this endpoint never reveals whether an
        // email address is already subscribed.

        return $this->respondSent($request);
    }

    public function confirm(string $token): View
    {
        $subscriber = Subscriber::where('confirm_token', $token)->first();
        $success = false;

        if ($subscriber) {
            $subscriber->markConfirmed();
            $success = true;
        }

        $seo = new SeoService;
        $seo->title = __('subscribe.confirm_title').' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        return view('subscribers.confirm', compact('success', 'seo'));
    }

    public function unsubscribe(string $token): View
    {
        $subscriber = Subscriber::where('unsubscribe_token', $token)->first();

        if ($subscriber && $subscriber->status !== 'unsubscribed') {
            $subscriber->markUnsubscribed();
        }

        $seo = new SeoService;
        $seo->title = __('subscribe.unsubscribe_title').' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        // A valid token always renders the "you're out" confirmation, even
        // if it was already unsubscribed (e.g. link clicked twice) — only
        // an unrecognised token counts as a failure.
        $success = (bool) $subscriber;

        return view('subscribers.unsubscribe', compact('success', 'seo'));
    }

    public function preferences(string $token): View
    {
        $subscriber = Subscriber::where('unsubscribe_token', $token)->firstOrFail();

        $seo = new SeoService;
        $seo->title = __('subscribe.preferences_title').' | CryptoInfo';
        $seo->robots = 'noindex,nofollow';

        return view('subscribers.preferences', compact('subscriber', 'seo'));
    }

    public function updatePreferences(Request $request, string $token): RedirectResponse
    {
        $subscriber = Subscriber::where('unsubscribe_token', $token)->firstOrFail();

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(Subscriber::LOCALES)],
            'action' => ['nullable', 'string', Rule::in(['unsubscribe', 'resubscribe'])],
        ]);

        $subscriber->locale = $validated['locale'];

        $action = $validated['action'] ?? null;

        if ($action === 'unsubscribe') {
            $subscriber->status = 'unsubscribed';
        } elseif ($action === 'resubscribe' && $subscriber->status === 'unsubscribed') {
            $subscriber->status = 'pending';
            $subscriber->confirmed_at = null;
            $subscriber->confirm_token = Str::random(48);
        }

        $subscriber->save();

        if ($action === 'resubscribe') {
            $this->sendConfirmation($subscriber);
        }

        return redirect()->route('subscribers.preferences', $subscriber->unsubscribe_token)
            ->with('preferences_updated', true);
    }

    private function sendConfirmation(Subscriber $subscriber): void
    {
        Mail::to($subscriber->email)
            ->locale($subscriber->locale)
            ->send(new SubscriberConfirmationMail($subscriber));
    }

    private function respondSent(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => __('newsletter.success')]);
        }

        return redirect()->back()->with('newsletter_sent', true);
    }
}
