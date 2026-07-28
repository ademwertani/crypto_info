<?php

namespace App\Models;

use App\Mail\Member\ResetMemberPasswordMail;
use App\Mail\Member\VerifyMemberEmailMail;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class Member extends Authenticatable implements MustVerifyEmailContract
{
    use HasFactory, MustVerifyEmail, Notifiable;

    // Same 6-locale list duplicated per-module elsewhere in the app (see
    // SetLocale, Subscriber::LOCALES) rather than a shared import.
    public const LOCALES = ['en', 'fr', 'ar', 'es', 'de', 'pt'];

    protected $fillable = [
        'name', 'email', 'password', 'locale',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Overrides the MustVerifyEmail trait default so the email matches the
     * rest of the site's themed/translated mail (see SubscriberConfirmationMail)
     * instead of Laravel's generic notification markdown template.
     */
    public function sendEmailVerificationNotification(): void
    {
        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $this->getKey(), 'hash' => sha1($this->getEmailForVerification())]
        );

        Mail::to($this->email)->locale($this->locale)->send(new VerifyMemberEmailMail($this, $verifyUrl));
    }

    public function sendPasswordResetNotification($token): void
    {
        $resetUrl = route('password.reset', ['token' => $token, 'email' => $this->email]);

        Mail::to($this->email)->locale($this->locale)->send(new ResetMemberPasswordMail($this, $resetUrl));
    }

    public function watchlist(): HasMany
    {
        return $this->hasMany(Watchlist::class)->orderBy('position');
    }
}
