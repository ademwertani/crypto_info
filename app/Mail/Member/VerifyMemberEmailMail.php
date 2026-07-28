<?php

namespace App\Mail\Member;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class VerifyMemberEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Member $member, public string $verifyUrl) {}

    public function build(): self
    {
        return $this
            ->subject(__('auth.verify_email_subject'))
            ->view('emails.member-verify-email', [
                'verifyUrl' => $this->verifyUrl,
                'member' => $this->member,
            ]);
    }
}
