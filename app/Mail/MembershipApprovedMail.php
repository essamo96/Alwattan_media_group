<?php

namespace App\Mail;

use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MembershipApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Member $member,
        public string $plainPassword,
        public string $loginUrl,
        public bool $permanent = true
    ) {
    }

    public function build()
    {
        return $this->subject('Your membership has been approved — Alwattan Media Group')
            ->view('emails.membership.approved');
    }
}
