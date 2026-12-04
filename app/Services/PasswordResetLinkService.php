<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Forgot password?" on the portal login (4 Dec 2026). Emails a one-time link to /reset-password/{token}?email=...,
 * which LearnerPasswordSetupController already handles (new password + Microsoft password).
 * The token is kept hashed in password_reset_tokens (one row per login, so a new link replaces the old one) and
 * lasts config('auth.passwords.users.expire') minutes. The CRM's "Send reset link" button writes the same row.
 *
 * Where the link goes: the personal email in the CRM (user_detail.personal_email). Learners can't open their
 * student mailbox (DS…@inspirecollegeoflearning.com) without the password, so that address is never used; a partner
 * login is a real address and is used when there is no personal email.
 */
final class PasswordResetLinkService
{
    public const STUDENT_DOMAIN = '@inspirecollegeoflearning.com';

    /** Don't send another link to the same account within this many seconds (stops repeated clicks / email bombing). */
    public const RESEND_GAP_SECONDS = 120;

    /** The account for an email the person typed: their portal login, or the personal email on their CRM profile. */
    public function findUser(string $email): ?User
    {
        $email = Str::lower(trim($email));
        if ($email === '') {
            return null;
        }

        $user = User::query()->whereRaw('LOWER(email_address) = ?', [$email])->first();
        if ($user) {
            return $user;
        }

        $ids = rescue(fn () => DB::connection('mysql_crm')->table('user_detail')
            ->whereRaw('LOWER(personal_email) = ?', [$email])
            ->pluck('learner_id')->filter()->unique()->values()->all(), [], false);

        // Two learners sharing one personal email: don't guess, admissions can send the link from the CRM.
        return count($ids) === 1 ? User::query()->find($ids[0]) : null;
    }

    /** Where the link is sent, or null when there is nowhere safe to send it. */
    public function recipient(User $user): ?string
    {
        $personal = trim((string) rescue(fn () => DB::connection('mysql_crm')->table('user_detail')
            ->where('learner_id', $user->id)->value('personal_email'), '', false));
        if (filter_var($personal, FILTER_VALIDATE_EMAIL)) {
            return $personal;
        }

        $login = trim((string) $user->email_address);

        return $login !== '' && !Str::endsWith(Str::lower($login), self::STUDENT_DOMAIN) ? $login : null;
    }

    /** True when a link was sent to this account in the last RESEND_GAP_SECONDS. */
    public function sentRecently(User $user): bool
    {
        $createdAt = DB::connection('mysql_portal')->table('password_reset_tokens')
            ->where('email', $user->email_address)->value('created_at');

        return $createdAt && now()->diffInSeconds(\Illuminate\Support\Carbon::parse($createdAt), true) < self::RESEND_GAP_SECONDS;
    }

    /**
     * Make a new link and email it. Returns the address it went to, or null when nothing was sent
     * (no safe address, disabled account). Mail errors are thrown to the caller.
     */
    public function send(User $user, string $source = 'portal'): ?string
    {
        if ((int) $user->status_id === 4) { // disabled
            Log::info('Password reset link not sent: account disabled', ['portal_user_id' => $user->id, 'source' => $source]);
            return null;
        }

        $to = $this->recipient($user);
        if (!$to) {
            Log::warning('Password reset link not sent: no personal email', ['portal_user_id' => $user->id, 'source' => $source]);
            return null;
        }

        $token = Str::random(64);
        DB::connection('mysql_portal')->table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email_address],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $hours = max(1, intdiv((int) config('auth.passwords.users.expire', 60), 60));
        $html = view('emails.password-reset-link', [
            'name' => trim((string) $user->first_name) ?: 'Learner',
            'login' => $user->email_address,
            // Same base address as the activation links (AccountSetupTokenService::setupUrl), which work on live.
            'url' => rtrim((string) env('LEARNER_PORTAL_URL', config('app.url')), '/')
                . '/reset-password/' . $token . '?email=' . rawurlencode($user->email_address),
            'hours' => $hours,
        ])->render();

        app(MicrosoftGraphService::class)->sendMail('Reset your ICOL portal password', $html, $to);

        Log::info('Password reset link sent', ['portal_user_id' => $user->id, 'source' => $source]);

        return $to;
    }
}
