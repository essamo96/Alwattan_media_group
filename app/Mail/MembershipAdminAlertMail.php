<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipAdminAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Member $member)
    {
    }

    public function build()
    {
        return $this->subject('New membership request — ' . $this->member->name)
            ->view('emails.membership.admin_alert');
    }
}
