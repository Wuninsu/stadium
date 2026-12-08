<?php

namespace App\Services;

use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class OtpVerificationService
{
    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        Mail::raw("Your Aliu Mahama Sports Stadium verification code is: {$code}", function ($message) use ($user) {
            $message->to($user->email)->subject('Verify your email');
        });

        DB::transaction(function () use ($user, $code): void {
            $now = now();

            $user->otpVerifications()
                ->whereNull('verified_at')
                ->update(['expires_at' => $now]);

            $user->otpVerifications()->create([
                'code' => $code,
                'expires_at' => $now->copy()->addMinutes(15),
            ]);
        });
    }

    /**
     * Returns the number of seconds to wait when throttled, or null when sent.
     */
    public function resend(User $user): ?int
    {
        $key = 'otp-resend:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 1)) {
            return RateLimiter::availableIn($key);
        }

        RateLimiter::hit($key, 60);
        $this->send($user);

        return null;
    }

    public function verify(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $otp = OtpVerification::query()
                ->where('user_id', $user->id)
                ->where('code', $code)
                ->whereNull('verified_at')
                ->where('expires_at', '>', now())
                ->latest()
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return false;
            }

            $otp->update(['verified_at' => now()]);
            $user->email_verified_at = now();
            $user->save();

            return true;
        });
    }
}
