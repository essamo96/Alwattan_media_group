<?php

namespace App\Services;

use App\Mail\MembershipAdminAlertMail;
use App\Mail\MembershipApprovedMail;
use App\Mail\MembershipPendingMail;
use App\Mail\MembershipRejectedMail;
use App\Models\Member;
use App\Models\Settings;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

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

        try {
            if ($member->email) {
                Mail::to($member->email)->send(new MembershipPendingMail($member));
            }
            $adminEmail = null;
            if (Schema::hasTable('settings')) {
                $adminEmail = Settings::query()->value('contact_email');
            }
            if ($adminEmail) {
                Mail::to($adminEmail)->send(new MembershipAdminAlertMail($member));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $member;
    }

    /**
     * Saves a password the member can keep using (no forced change) and emails it.
     *
     * @return array{username:string,password:string,mailed:bool,mail_error:?string}
     */
    public function grantPermanentAccess(Member $member, int $adminId, ?string $plain = null, ?string $username = null): array
    {
        $username = $username !== null ? trim($username) : '';
        if ($username !== '') {
            $member->username = $username;
        } elseif (!$member->username) {
            $member->username = Member::generateUniqueUsername($member->name);
        }

        $plain = $plain ?: $this->generatePassword();
        $member->password = Hash::make($plain);
        $member->must_change_password = false;
        $member->membership_status = 'approved';
        $member->rejection_reason = null;
        $member->approved_by = $adminId ?: null;
        $member->approved_at = $member->approved_at ?: now();
        $member->save();

        $mail = $this->sendApprovedMail($member, $plain);

        return [
            'username' => (string) $member->username,
            'password' => $plain,
            'mailed' => $mail['ok'],
            'mail_error' => $mail['error'],
        ];
    }

    public function reject(Member $member, int $adminId, ?string $reason): void
    {
        $member->membership_status = 'rejected';
        $member->rejection_reason = $reason;
        $member->approved_by = $adminId ?: null;
        $member->approved_at = now();
        $member->save();

        try {
            if ($member->email) {
                Mail::to($member->email)->send(new MembershipRejectedMail($member));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function generatePassword(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $last = strlen($alphabet) - 1;
        $password = '';
        for ($i = 0; $i < 10; $i++) {
            $password .= $alphabet[random_int(0, $last)];
        }

        return $password;
    }

    /** @return array{ok:bool,error:?string} */
    public function sendApprovedMail(Member $member, string $plain): array
    {
        try {
            if (!$member->email) {
                return ['ok' => false, 'error' => 'لا يوجد بريد للعضو'];
            }
            Mail::to($member->email)->send(new MembershipApprovedMail(
                $member,
                $plain,
                route('portal.login'),
                true
            ));

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 180)];
        }
    }
}
