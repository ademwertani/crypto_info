<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'unsubscribed'];

    // Same 6-locale list as SetLocale/LocaleController — kept as its own
    // constant here rather than a shared import, matching how this list is
    // already duplicated per-module across the app.
    public const LOCALES = ['en', 'fr', 'ar', 'es', 'de', 'pt'];

    protected $fillable = [
        'email', 'locale', 'status', 'confirm_token', 'unsubscribe_token', 'source', 'confirmed_at', 'ip',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $subscriber) {
            $subscriber->confirm_token ??= Str::random(48);
            $subscriber->unsubscribe_token ??= Str::random(48);
        });
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /** The only audience allowed to receive marketing sends — everyone else is mid-opt-in or opted out. */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeUnsubscribed(Builder $query): Builder
    {
        return $query->where('status', 'unsubscribed');
    }

    public function markConfirmed(): void
    {
        $this->forceFill([
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'confirm_token' => null,
        ])->save();
    }

    public function markUnsubscribed(): void
    {
        $this->forceFill(['status' => 'unsubscribed'])->save();
    }

    /** Re-opt-in after unsubscribing still requires a fresh confirmation click — consent can't be assumed from a stale click. */
    public function restartOptIn(): void
    {
        $this->forceFill([
            'status' => 'pending',
            'confirmed_at' => null,
            'confirm_token' => Str::random(48),
        ])->save();
    }
}
