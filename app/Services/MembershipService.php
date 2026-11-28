<?php

namespace App\Services;

use App\Events\NewMembershipRequest;
use App\Mail\MembershipAdminAlertMail;
use App\Mail\MembershipApprovedMail;
use App\Mail\MembershipPendingMail;
use App\Mail\MembershipRejectedMail;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MembershipService
{
    public function submitRequest(array $data): Member
    {
        $member = Member::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'notes' => $data['notes'] ?? null,
            'membership_status' => 'pending',
        ]);

        // Broadcast first so admin toast is not delayed/blocked by SMTP
        Realtime::dispatch(new NewMembershipRequest($member));

        $this->notifyApplicantPending($member);
        $this->notifyAdminsOfNewRequest($member);

        return $member;
    }

    public function approve(Member $member, User $admin): Member
    {
        $username = $member->username ?: Member::generateUniqueUsername($member->name);
        $plainPassword = Str::random(10);

        $member->update([
            'username' => $username,
            'password' => Hash::make($plainPassword),
            'membership_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => null,
            'must_change_password' => true,
        ]);

        $loginUrl = route('portal.login');

        try {
            Mail::to($member->email)->send(new MembershipApprovedMail($member, $plainPassword, $loginUrl));
        } catch (\Throwable $e) {
            report($e);
        }

        MemberNotifier::send(
            $member,
            'membership_approved',
            'تم قبول عضويتك',
            'Membership Approved',
            'يمكنك الآن الدخول إلى بوابة المستخدم.',
            'You can now access the user portal.',
            $loginUrl
        );

        return $member->fresh();
    }

    public function reject(Member $member, User $admin, string $reason): Member
    {
        // Status update only — never soft/hard delete the member row
        $member->update([
            'membership_status' => 'rejected',
            'approved_by' => $admin->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $member = $member->fresh();

        try {
            Mail::to($member->email)->send(new MembershipRejectedMail($member));
        } catch (\Throwable $e) {
            report($e);
        }

        // Pending applicants have no portal session yet — skip live alert noise
        if ($member->isApproved()) {
            MemberNotifier::send(
                $member,
                'membership_rejected',
                'تم رفض طلب العضوية',
                'Membership Rejected',
                $reason,
                $reason
            );
        } else {
            try {
                $member->notify(new \App\Notifications\PortalDatabaseNotification(
                    'membership_rejected',
                    'تم رفض طلب العضوية',
                    'Membership Rejected',
                    $reason,
                    $reason
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $member;
    }

    private function notifyApplicantPending(Member $member): void
    {
        try {
            Mail::to($member->email)->send(new MembershipPendingMail($member));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function notifyAdminsOfNewRequest(Member $member): void
    {
        $emails = User::query()
            ->where('status', 1)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->get()
            ->filter(function (User $user) {
                try {
                    return $user->can('admin.membership_requests.view')
                        || $user->can('admin.membership_requests.approve');
                } catch (\Throwable $e) {
                    return false;
                }
            })
            ->pluck('email')
            ->unique()
            ->filter()
            ->values()
            ->all();

        if (empty($emails)) {
            $fallback = config('mail.from.address');
            if ($fallback) {
                $emails = [$fallback];
            }
        }

        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(new MembershipAdminAlertMail($member));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
