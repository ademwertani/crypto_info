<?php

namespace App\Mail\Member;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ResetMemberPasswordMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Member $member, public string $resetUrl) {}

    public function build(): self
    {
        return $this
            ->subject(__('auth.reset_password_subject'))
            ->view('emails.member-reset-password', [
                'resetUrl' => $this->resetUrl,
                'member' => $this->member,
            ]);
    }
}
