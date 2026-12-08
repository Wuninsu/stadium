<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Services\OtpVerificationService;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Livewire\Attributes\Validate;
use Livewire\Component;

class RegisterPage extends Component
{
    #[Validate('required|string|max:100')]
    public string $first_name = '';

    #[Validate('required|string|max:100')]
    public string $last_name = '';

    #[Validate('nullable|string|max:150')]
    public string $organisation = '';

    #[Validate('required|email|unique:users,email')]
    public string $email = '';

    #[Validate('required|string|min:8')]
    public string $password = '';

    #[Validate('accepted')]
    public bool $terms = false;

    public function register()
    {
        $this->validate();

        $user = User::create([
            'name' => trim("{$this->first_name} {$this->last_name}"),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'organisation' => $this->organisation ?: null,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => 'customer',
        ]);

        try {
            app(OtpVerificationService::class)->send($user);
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            session()->flash('otp_delivery_error', 'We could not send a verification email. Use the resend option to try again.');
        }

        session(['otp_user_id' => $user->id]);

        return redirect()->route('otp.verify');
    }

    public function render()
    {
        return view('livewire.auth.register-page')->layout('layouts.auth', [
            'title' => 'Create Account',
            'eyebrow' => 'Create an account',
            'heading' => 'Track every booking in one place.',
            'tagline' => 'Clubs, schools and organisers get faster approvals and a full booking history.',
            'steps' => [true, false, false],
        ]);
    }
}
