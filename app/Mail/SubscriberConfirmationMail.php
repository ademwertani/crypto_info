<?php

namespace App\Mail;

use App\Models\Subscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriberConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Subscriber $subscriber) {}

    public function build(): self
    {
        return $this
            ->subject(__('subscribe.email_subject'))
            ->view('emails.subscriber-confirmation', [
                'confirmUrl' => route('subscribers.confirm', $this->subscriber->confirm_token),
            ]);
    }
}
