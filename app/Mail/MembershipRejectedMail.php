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
        return $this->subject('تم رفض طلب العضوية / Membership Request Rejected')
            ->view('emails.membership.rejected');
    }
}
