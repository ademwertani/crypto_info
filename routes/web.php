<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdvertiseController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\Auth\AuthViewController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\CryptoController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MarketController;
use App\Http\Controllers\MoneyPageController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PlatformComparisonController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StaticPageController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\WatchlistController;
use App\Models\Redirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{locale}', [LocaleController::class, 'switch'])
    ->where('locale', 'en|fr|ar|es|de|pt')
    ->name('locale.switch');

Route::get('/', [CryptoController::class, 'index'])->name('crypto.index');

Route::get('/currencies/{slug}', [CryptoController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('crypto.show');

Route::get('/crypto/{slug}-price', [CryptoController::class, 'show'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('crypto.show.seo');

Route::get('/compare', [CompareController::class, 'chooser'])->name('crypto.compare.chooser');
Route::get('/compare/{slugA}-vs-{slugB}', [CompareController::class, 'show'])
    ->where(['slugA' => '[a-z0-9\-]+', 'slugB' => '[a-z0-9\-]+'])
    ->name('crypto.compare');

Route::get('/gainers', [MarketController::class, 'gainers'])->name('market.gainers');
Route::get('/losers', [MarketController::class, 'losers'])->name('market.losers');
Route::get('/trending', [MarketController::class, 'trending'])->name('market.trending');
Route::get('/best-performing-coins', [MarketController::class, 'gainers'])->name('market.best-performing');
Route::get('/worst-performing-coins', [MarketController::class, 'losers'])->name('market.worst-performing');
Route::get('/trending-cryptocurrencies', [MarketController::class, 'trending'])->name('market.trending-seo');
Route::get('/fear-and-greed-index', [MarketController::class, 'fearGreed'])->name('market.fear-greed');
Route::get('/bitcoin-dominance', [MarketController::class, 'bitcoinDominance'])->name('market.bitcoin-dominance');
Route::get('/crypto-market-cap', [MarketController::class, 'globalMarketCap'])->name('market.global-cap');
Route::get('/global-crypto-volume', [MarketController::class, 'globalMarketCap'])->name('market.global-volume');

Route::get('/compare-platforms', [PlatformComparisonController::class, 'index'])->name('platforms.compare');

Route::get('/blog', [ArticleController::class, 'index'])->name('blog.index');
Route::get('/blog/{article:slug}', [ArticleController::class, 'show'])
    ->where('article', '[a-z0-9\-]+')
    ->name('blog.show');

Route::get('/news', [NewsController::class, 'index'])->name('news.index');
// Both registered ABOVE the {news:slug} wildcard below — otherwise Laravel's
// route-model-binding would try (and fail) to resolve a NewsPost with
// slug "today"/"archive" before ever reaching these.
Route::get('/news/today', [NewsController::class, 'today'])->name('news.today');
Route::get('/news/archive', [NewsController::class, 'archive'])->name('news.archive');
Route::get('/news/{news:slug}', [NewsController::class, 'show'])
    ->where('news', '[a-z0-9\-]+')
    ->name('news.show');

Route::get('/guides', [MoneyPageController::class, 'index'])->name('guides.index');
Route::get('/guides/{moneyPage:slug}', [MoneyPageController::class, 'show'])
    ->where('moneyPage', '[a-z0-9\-]+')
    ->name('guides.show')
    // Implicit binding 404s before the controller ever runs when no
    // MoneyPage matches — this is where an old, no-longer-existing guide
    // slug gets one last chance to resolve via a single-hop redirect (see
    // App\Models\Redirect) before falling through to a real 404.
    ->missing(fn (Request $request) => Redirect::resolve($request->path()) ?? abort(404));
Route::get('/guides/{moneyPage:slug}/preview', [MoneyPageController::class, 'preview'])
    ->where('moneyPage', '[a-z0-9\-]+')
    ->name('guides.preview');

Route::get('/about', [StaticPageController::class, 'about'])->name('pages.about');
Route::get('/privacy-policy', [StaticPageController::class, 'privacy'])->name('pages.privacy');
Route::get('/terms-of-service', [StaticPageController::class, 'terms'])->name('pages.terms');

Route::get('/advertise', [AdvertiseController::class, 'show'])->name('advertise.show');
Route::post('/advertise', [AdvertiseController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('advertise.store');

// Newsletter — double opt-in subscriber list (RGPD). "/subscribe" is used
// (not "/newsletter/subscribe") so this never collides with the old,
// non-compliant newsletter routes that RemovedUserNewsletterRoutesTest
// asserts stay gone.
Route::post('/subscribe', [SubscriberController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('subscribers.store');
Route::get('/subscribe/confirm/{token}', [SubscriberController::class, 'confirm'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('subscribers.confirm');
Route::get('/subscribe/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('subscribers.unsubscribe');
// Same handler, same URI, POST verb — RFC 8058 one-click unsubscribe. Mail
// clients that honor List-Unsubscribe-Post (see CryptoMorningDigestMail)
// POST here instead of following the link, so this has to exist alongside
// the GET route above or their request just 404s.
Route::post('/subscribe/unsubscribe/{token}', [SubscriberController::class, 'unsubscribe'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('subscribers.unsubscribe.post');
Route::get('/subscribe/preferences/{token}', [SubscriberController::class, 'preferences'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('subscribers.preferences');
Route::post('/subscribe/preferences/{token}', [SubscriberController::class, 'updatePreferences'])
    ->where('token', '[A-Za-z0-9]{20,64}')
    ->name('subscribers.preferences.update');

// Member auth (guard: 'member', fully separate from Filament's admin
// 'web' guard — see config/auth.php, config/fortify.php). Fortify handles
// every POST/PUT action route automatically (login, register, password
// reset/update, email verification, profile update — see `php artisan
// route:list`); these are only the themed/translated GET view routes,
// which 'fortify.views' => false leaves for the app to register itself.
Route::get('/login', [AuthViewController::class, 'login'])
    ->middleware('guest:member')
    ->name('login');
Route::get('/register', [AuthViewController::class, 'register'])
    ->middleware('guest:member')
    ->name('register');
Route::get('/forgot-password', [AuthViewController::class, 'forgotPassword'])
    ->middleware('guest:member')
    ->name('password.request');
Route::get('/reset-password/{token}', [AuthViewController::class, 'resetPassword'])
    ->middleware('guest:member')
    ->name('password.reset');
Route::get('/email/verify', [AuthViewController::class, 'verifyEmailNotice'])
    ->middleware('auth:member')
    ->name('verification.notice');

Route::get('/account', [AccountController::class, 'show'])
    ->middleware('auth:member')
    ->name('account.show');
Route::delete('/account', [AccountController::class, 'destroy'])
    ->middleware(['auth:member', 'verified:member', 'throttle:5,1'])
    ->name('account.destroy');

// Watchlist (guard: 'member'). /watchlist itself is deliberately NOT behind
// auth:member — a guest gets an engaging "create an account" page at the
// same URL instead of a bare redirect (see WatchlistController::index()).
// The mutating endpoints below are real auth:member routes.
Route::get('/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
Route::post('/watchlist', [WatchlistController::class, 'store'])
    ->middleware('auth:member')
    ->name('watchlist.store');
Route::delete('/watchlist/{crypto}', [WatchlistController::class, 'destroy'])
    ->middleware('auth:member')
    ->name('watchlist.destroy');
Route::post('/watchlist/reorder', [WatchlistController::class, 'reorder'])
    ->middleware('auth:member')
    ->name('watchlist.reorder');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/robots.txt', fn () => Response::make(
    "User-agent: *\nDisallow: /lang/\nDisallow: /api/\nSitemap: ".url('/sitemap.xml')."\n",
    200,
    ['Content-Type' => 'text/plain']
));
