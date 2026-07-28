<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class CryptoMorningDigestMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $digest  Shared across every recipient — see CryptoMorningDigestService.
     */
    public function __construct(public Subscriber $subscriber, public array $digest) {}

    public function build(): self
    {
        return $this
            ->subject(__('newsletter.morning_subject', ['date' => $this->digest['date']->format('d M Y')]))
            ->view('emails.crypto-morning', [
                'digest' => $this->digest,
                'unsubscribeUrl' => route('subscribers.unsubscribe', $this->subscriber->unsubscribe_token),
                'preferencesUrl' => route('subscribers.preferences', $this->subscriber->unsubscribe_token),
            ]);
    }

    /** RFC 8058 one-click unsubscribe — recognised by Gmail/Outlook/Yahoo to show a native "Unsubscribe" affordance next to the sender. */
    public function headers(): Headers
    {
        $unsubscribeUrl = route('subscribers.unsubscribe', $this->subscriber->unsubscribe_token);

        return new Headers(
            text: [
                'List-Unsubscribe' => "<{$unsubscribeUrl}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }
}
