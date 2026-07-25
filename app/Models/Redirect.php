<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * A single-hop 301/302 from an old, no-longer-resolvable path to its
 * closest current equivalent — see routes/web.php's `->missing()` handler
 * on the guides.show route, the only place this is consulted today.
 *
 * Deliberately enforces "single hop" at write time (see booted() below)
 * rather than trying to detect/collapse chains at read time: a redirect
 * whose target is itself redirected elsewhere is refused outright, so a
 * chain can never be created via this admin UI in the first place.
 */
class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status_code', 'reason'];

    protected $casts = [
        'status_code' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $redirect) {
            $redirect->from_path = ltrim((string) $redirect->from_path, '/');
            $redirect->to_path = ltrim((string) $redirect->to_path, '/');

            if ($redirect->from_path === $redirect->to_path) {
                throw ValidationException::withMessages([
                    'to_path' => 'A redirect cannot point to itself.',
                ]);
            }

            // Someone already redirects TO the path this one would redirect
            // FROM — i.e. this would be reached only via that other
            // redirect, making it dead weight at best and a chain at worst.
            if (static::where('to_path', $redirect->from_path)->where('id', '!=', $redirect->id ?? 0)->exists()) {
                throw ValidationException::withMessages([
                    'from_path' => 'Another redirect already points here. Update that redirect\'s destination directly instead of chaining a second one.',
                ]);
            }

            // This one's destination is ITSELF an old path that redirects
            // elsewhere — point straight at the final destination instead.
            if (static::where('from_path', $redirect->to_path)->where('id', '!=', $redirect->id ?? 0)->exists()) {
                throw ValidationException::withMessages([
                    'to_path' => 'This destination is itself redirected elsewhere. Point directly at the final destination instead of chaining redirects.',
                ]);
            }
        });
    }

    /** Null if $path has no redirect on file. */
    public static function resolve(string $path): ?RedirectResponse
    {
        $redirect = static::where('from_path', ltrim($path, '/'))->first();

        if (! $redirect) {
            return null;
        }

        return redirect()->to('/'.$redirect->to_path, $redirect->status_code);
    }
}
