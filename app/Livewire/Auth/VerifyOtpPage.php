<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\OtpVerificationService;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Livewire\Component;

class VerifyOtpPage extends Component
{
    public array $digits = ['', '', '', '', '', ''];

    public bool $verified = false;

    public ?string $maskedEmail = null;

    public function mount()
    {
        $user = $this->resolveUser();

        if ($user) {
            $this->maskedEmail = $user->email;
        }
    }

    protected function resolveUser(): ?User
    {
        $userId = session('otp_user_id');

        return $userId ? User::find($userId) : null;
    }

    public function verify()
    {
        $user = $this->resolveUser();

        if (! $user) {
            $this->addError('code', 'Your verification session has expired. Please register again.');

            return;
        }

        $code = implode('', $this->digits);

        if (! app(OtpVerificationService::class)->verify($user, $code)) {
            $this->addError('code', 'That code is invalid or has expired.');

            return;
        }

        $this->verified = true;
    }

    public function resend()
    {
        $user = $this->resolveUser();

        if (! $user || $user->email_verified_at) {
            $this->addError('delivery', 'We could not send a verification code. Return to registration and try again.');

            return;
        }

        try {
            $retryAfter = app(OtpVerificationService::class)->resend($user);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $this->addError('delivery', 'We could not send a verification code. Please try again later.');

            return;
        }

        if ($retryAfter !== null) {
            $this->addError('delivery', "Please wait {$retryAfter} seconds before requesting another code.");

            return;
        }

        session()->flash('otp_delivery_sent', 'A new verification code was sent.');
    }

    public function render()
    {
        return view('livewire.auth.verify-otp-page')->layout('layouts.auth', [
            'title' => 'Verify Email',
            'eyebrow' => 'Verification',
            'heading' => 'One last check.',
            'tagline' => "Confirming it's you keeps bookings and match tickets secure.",
            'steps' => [true, true, false],
        ]);
    }
}
