<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Member $member)
    {
    }

    public function build()
    {
        return $this->subject('An update on your membership request — Alwattan Media Group')
            ->view('emails.membership.rejected');
    }
}
