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
        public string $loginUrl
    ) {
    }

    public function build()
    {
        return $this->subject('تم قبول عضويتك / Membership Approved')
            ->view('emails.membership.approved');
    }
}
