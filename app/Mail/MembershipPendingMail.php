<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipPendingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Member $member)
    {
    }

    public function build()
    {
        return $this->subject('Your membership request has been received — Alwattan Media Group')
            ->view('emails.membership.pending');
    }
}
