<?php

namespace App\Services;

use App\Models\Cryptocurrency;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Converts a coin's remote CoinGecko logo (an oversized PNG served from a
 * third-party origin) into a small, self-hosted WebP thumbnail — the
 * "next-gen format" + "properly sized image" + "no extra origin" Lighthouse
 * asks for. Never called synchronously during a page render: `warm()` is
 * run ahead of time (see WarmCoinImageCache), and localUrlFor() only ever
 * reads what's already on disk, so a slow/failed CoinGecko fetch can never
 * slow down or break a real page load — callers always have the original
 * remote URL as a fallback.
 *
 * Written to the `public` disk (public/storage/coin-images/, via the
 * storage:link symlink) and referenced by that static URL — deliberately
 * NOT served through a Laravel route/controller. A page like the market
 * table renders up to ~50 of these; routing each one through PHP would
 * make every image request compete for a PHP-FPM (or, worse, `php artisan
 * serve`'s single-threaded) worker instead of being handled directly by
 * the web server the way any other static asset is. Real long-lived
 * Cache-Control on /storage/coin-images/* is a web-server config concern
 * (see the .htaccess rules this app ships for Apache) — Laravel code
 * can't set HTTP headers on a request it never receives.
 */
class CoinImageCacheService
{
    // Larger than every current on-page display size (28-56px) to stay
    // sharp on HiDPI screens, small enough to still be a real byte saving
    // versus CoinGecko's untouched "large" (~250px) source.
    private const MAX_DIMENSION = 128;

    private const DISK = 'public';

    private const DIR = 'coin-images';

    // Public: App\Models\... could forget this on write if we ever need
    // sub-5-minute freshness; not needed today (see warm()'s docblock).
    public const WARMED_SET_CACHE_KEY = 'coin_image_warmed_filenames';

    public function localUrlFor(Cryptocurrency $coin): ?string
    {
        $filename = $this->filenameFor($coin);

        if ($filename === null || ! isset($this->warmedFilenames()[$filename])) {
            return null;
        }

        return Storage::disk(self::DISK)->url(self::DIR.'/'.$filename);
    }

    /** Fetches, converts and caches this coin's logo. Returns false without throwing on any failure. */
    public function warm(Cryptocurrency $coin): bool
    {
        $filename = $this->filenameFor($coin);
        if ($filename === null) {
            return false;
        }

        $path = self::DIR.'/'.$filename;
        if (Storage::disk(self::DISK)->exists($path)) {
            return true; // already warm — content-addressed filename, nothing to redo
        }

        try {
            // CoinGecko image URLs follow .../large/xxx.png?<version> — the
            // "small" variant (~100px) is already much closer to what this
            // app ever displays (28-56px) than "large" (~250px+), so we
            // start from a smaller source before our own resize below.
            $sourceUrl = str_replace('/large/', '/small/', (string) $coin->image_url);

            $response = Http::timeout(10)->get($sourceUrl);
            if (! $response->successful()) {
                return false;
            }

            $webp = $this->convertToWebp($response->body());
            if ($webp === null) {
                return false;
            }

            Storage::disk(self::DISK)->put($path, $webp);

            return true;
        } catch (\Throwable $e) {
            Log::warning('CoinImageCacheService: failed to warm coin image', [
                'coin' => $coin->slug,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * One directory listing, cached — vs. a filesystem stat() per coin on
     * every page render (50 of them on the market table). A few minutes of
     * staleness between `warm()` writing a new file and it showing up here
     * is fine: warming runs on a daily schedule, nothing depends on
     * sub-5-minute freshness (same trade-off as this app's other
     * Cache::remember 5-10 min TTLs).
     *
     * @return array<string, true>
     */
    private function warmedFilenames(): array
    {
        return Cache::remember(self::WARMED_SET_CACHE_KEY, 300, function () {
            $files = Storage::disk(self::DISK)->files(self::DIR);

            return array_fill_keys(array_map('basename', $files), true);
        });
    }

    private function convertToWebp(string $sourceBytes): ?string
    {
        $src = @imagecreatefromstring($sourceBytes);
        if ($src === false) {
            return null;
        }

        $width = imagesx($src);
        $height = imagesy($src);
        $scale = min(1, self::MAX_DIMENSION / max($width, $height));
        $targetW = max(1, (int) round($width * $scale));
        $targetH = max(1, (int) round($height * $scale));

        $dst = imagecreatetruecolor($targetW, $targetH);
        imagesavealpha($dst, true);
        imagealphablending($dst, false);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $width, $height);
        imagedestroy($src);

        ob_start();
        imagewebp($dst, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($dst);

        return $bytes === false ? null : $bytes;
    }

    /** Content-addressed: changes automatically if CoinGecko's image_url changes. */
    private function filenameFor(Cryptocurrency $coin): ?string
    {
        if (blank($coin->slug) || blank($coin->image_url)) {
            return null;
        }

        $hash = substr(md5((string) $coin->image_url), 0, 10);

        return "{$coin->slug}-{$hash}.webp";
    }
}
