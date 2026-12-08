<?php

namespace App\Services;

use App\Mail\EmailActivationOtpMail;
use App\Models\EmailLog;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmailOtpService
{
    public const PURPOSE_ACCOUNT_ACTIVATION = 'account_activation';

    public function issueActivationOtp(User $user, bool $enforceCooldown = true, bool $throwOnMailFailure = true): bool
    {
        $expiryMinutes = (int) config('auth.otp.expiry_minutes', 15);
        ['record' => $otpRecord, 'plain_otp' => $plainOtp] = $this->createActivationOtpRecord($user, $enforceCooldown);

        return $this->dispatchActivationOtpEmail($user, $otpRecord, $plainOtp, $expiryMinutes, $throwOnMailFailure);
    }

    /**
     * Invalidate prior active OTPs and create a new hashed OTP record.
     *
     * @return array{record: EmailVerificationOtp, plain_otp: string}
     */
    public function createActivationOtpRecord(User $user, bool $enforceCooldown = true): array
    {
        $cooldownSeconds = (int) config('auth.otp.resend_cooldown_seconds', 60);
        $expiryMinutes = (int) config('auth.otp.expiry_minutes', 15);
        $maxAttempts = (int) config('auth.otp.max_attempts', 5);

        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = DB::transaction(function () use ($user, $enforceCooldown, $cooldownSeconds, $plainOtp, $expiryMinutes, $maxAttempts) {
            // Serialize concurrent OTP issuance/resends per user row
            User::where('id', $user->id)->lockForUpdate()->first();

            if ($enforceCooldown) {
                $recent = EmailVerificationOtp::where('user_id', $user->id)
                    ->where('purpose', self::PURPOSE_ACCOUNT_ACTIVATION)
                    ->whereNull('consumed_at')
                    ->whereNull('invalidated_at')
                    ->latest('id')
                    ->first();

                if ($recent && $recent->last_sent_at && $recent->last_sent_at->gt(now()->subSeconds($cooldownSeconds))) {
                    $waitSeconds = (int) now()->diffInSeconds($recent->last_sent_at->copy()->addSeconds($cooldownSeconds), false);
                    $waitSeconds = max(1, $waitSeconds);
                    throw ValidationException::withMessages([
                        'email' => ["Please wait {$waitSeconds} seconds before requesting a new verification code."],
                    ]);
                }
            }

            // Invalidate all prior active OTPs for this user and purpose
            EmailVerificationOtp::where('user_id', $user->id)
                ->where('purpose', self::PURPOSE_ACCOUNT_ACTIVATION)
                ->whereNull('consumed_at')
                ->whereNull('invalidated_at')
                ->update(['invalidated_at' => now()]);

            return EmailVerificationOtp::create([
                'user_id' => $user->id,
                'purpose' => self::PURPOSE_ACCOUNT_ACTIVATION,
                'otp_hash' => Hash::make($plainOtp),
                'expires_at' => now()->addMinutes($expiryMinutes),
                'attempts' => 0,
                'max_attempts' => $maxAttempts,
                'last_sent_at' => now(),
            ]);
        }, 3);

        return [
            'record' => $record,
            'plain_otp' => $plainOtp,
        ];
    }

    public function dispatchActivationOtpEmail(
        User $user,
        EmailVerificationOtp $otpRecord,
        string $plainOtp,
        int $expiryMinutes,
        bool $throwOnFailure = true
    ): bool {
        try {
            Mail::to($user->email)->queue(new EmailActivationOtpMail($user, $plainOtp, $expiryMinutes));

            EmailLog::create([
                'recipient_email' => $user->email,
                'recipient_name' => $user->name,
                'subject' => 'Verify Your WearDay Account',
                'template_name' => 'emails.auth.activation-otp',
                'status' => 'queued',
                'payload' => [
                    'user_id' => $user->id,
                    'purpose' => self::PURPOSE_ACCOUNT_ACTIVATION,
                ],
                'sent_at' => now(),
            ]);

            return true;
        } catch (Throwable $e) {
            // Allow immediate resend recovery if initial queue dispatch failed
            $otpRecord->update(['last_sent_at' => null]);

            EmailLog::create([
                'recipient_email' => $user->email,
                'recipient_name' => $user->name,
                'subject' => 'Verify Your WearDay Account',
                'template_name' => 'emails.auth.activation-otp',
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'payload' => [
                    'user_id' => $user->id,
                    'purpose' => self::PURPOSE_ACCOUNT_ACTIVATION,
                ],
            ]);

            if ($throwOnFailure) {
                throw $e;
            }

            return false;
        }
    }

    /**
     * Verify a 6-digit activation OTP, mark user active & verified, and issue Sanctum token.
     *
     * @return array{user: User, token: string}
     */
    public function verifyActivationOtp(string $email, string $otp): array
    {
        $normalizedEmail = strtolower(trim($email));
        $user = User::where('email', $normalizedEmail)->first();

        if (!$user || $user->status !== 'pending_activation') {
            throw ValidationException::withMessages([
                'code' => ['Invalid or expired verification code.'],
            ]);
        }

        // Persist failed attempt increments even when throwing ValidationException
        $outcome = DB::transaction(function () use ($user, $otp) {
            $record = EmailVerificationOtp::where('user_id', $user->id)
                ->where('purpose', self::PURPOSE_ACCOUNT_ACTIVATION)
                ->whereNull('consumed_at')
                ->whereNull('invalidated_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$record || $record->consumed_at !== null || $record->invalidated_at !== null) {
                return ['ok' => false, 'message' => 'Invalid or expired verification code.'];
            }

            if ($record->expires_at->isPast()) {
                $record->update(['invalidated_at' => now()]);
                return ['ok' => false, 'message' => 'Your verification code has expired. Please request a new code.'];
            }

            if ($record->attempts >= $record->max_attempts) {
                $record->update(['invalidated_at' => now()]);
                return ['ok' => false, 'message' => 'Maximum verification attempts exceeded. Please request a new code.'];
            }

            if (!Hash::check($otp, $record->otp_hash)) {
                $newAttempts = $record->attempts + 1;
                $update = ['attempts' => $newAttempts];
                if ($newAttempts >= $record->max_attempts) {
                    $update['invalidated_at'] = now();
                }
                $record->update($update);

                return [
                    'ok' => false,
                    'message' => $newAttempts >= $record->max_attempts
                        ? 'Maximum verification attempts exceeded. Please request a new code.'
                        : 'Invalid or expired verification code.',
                ];
            }

            // Single-use consumption & account activation
            $record->update(['consumed_at' => now()]);

            $user->update([
                'status' => 'active',
                'email_verified_at' => now(),
                'activation_token' => null,
            ]);

            $token = $user->createToken('auth-token')->plainTextToken;

            return [
                'ok' => true,
                'user' => $user->fresh()->load('customerProfile', 'addresses', 'roles'),
                'token' => $token,
            ];
        }, 3);

        if (empty($outcome['ok'])) {
            throw ValidationException::withMessages([
                'code' => [$outcome['message']],
            ]);
        }

        return [
            'user' => $outcome['user'],
            'token' => $outcome['token'],
        ];
    }
}
