<?php

namespace Tests\Feature;

use DateTimeInterface;
use App\Livewire\Auth\RegisterPage;
use App\Models\OtpVerification;
use App\Services\OtpVerificationService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class OtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_and_persists_a_verification_code(): void
    {
        Mail::shouldReceive('raw')->once();

        Livewire::test(RegisterPage::class)
            ->set('first_name', 'Test')
            ->set('last_name', 'User')
            ->set('email', 'test@example.com')
            ->set('password', 'password123')
            ->set('terms', true)
            ->call('register')
            ->assertRedirect(route('otp.verify'));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $otp = $user->otpVerifications()->firstOrFail();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp->code);
        $this->assertTrue($otp->expires_at->isFuture());
    }

    public function test_registration_shows_a_generic_error_when_mail_delivery_fails(): void
    {
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('Private SMTP details'));

        Livewire::test(RegisterPage::class)
            ->set('first_name', 'Test')
            ->set('last_name', 'User')
            ->set('email', 'test@example.com')
            ->set('password', 'password123')
            ->set('terms', true)
            ->call('register')
            ->assertRedirect(route('otp.verify'));

        $this->assertSame(
            'We could not send a verification email. Use the resend option to try again.',
            session('otp_delivery_error'),
        );
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('otp_verifications', 0);

        $this->get(route('otp.verify'))
            ->assertOk()
            ->assertSee('We could not send a verification email.')
            ->assertDontSee('Private SMTP details');
    }

    public function test_invalid_code_does_not_verify_the_user(): void
    {
        $user = User::factory()->unverified()->create();
        $this->createOtp($user, '123456', now()->addMinutes(15));

        $this->assertFalse(app(OtpVerificationService::class)->verify($user, '999999'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $this->createOtp($user, '123456', now()->subSecond());

        $this->assertFalse(app(OtpVerificationService::class)->verify($user, '123456'));

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_valid_code_verifies_the_user(): void
    {
        $user = User::factory()->unverified()->create();
        $otp = $this->createOtp($user, '123456', now()->addMinutes(15));

        $this->assertDatabaseHas('otp_verifications', [
            'id' => $otp->id,
            'user_id' => $user->id,
            'code' => '123456',
            'verified_at' => null,
        ]);
        $this->assertTrue($otp->fresh()->expires_at->isFuture(), 'Expiry: ' . $otp->fresh()->expires_at . '; now: ' . now());
        $this->assertTrue(app(OtpVerificationService::class)->verify($user, '123456'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($otp->fresh()->verified_at);
    }

    public function test_resend_invalidates_previous_code_after_delivery(): void
    {
        $user = User::factory()->unverified()->create();
        $previousOtp = $this->createOtp($user, '123456', now()->addMinutes(15));
        RateLimiter::clear('otp-resend:' . $user->id);
        Mail::shouldReceive('raw')->once();

        $this->assertNull(app(OtpVerificationService::class)->resend($user));

        $this->assertTrue($previousOtp->fresh()->expires_at->lessThanOrEqualTo(now()));
        $this->assertSame(2, OtpVerification::where('user_id', $user->id)->count());
        $this->assertTrue($user->otpVerifications()->where('expires_at', '>', now())->exists());
    }

    public function test_resend_is_throttled(): void
    {
        $user = User::factory()->unverified()->create();
        RateLimiter::clear('otp-resend:' . $user->id);
        Mail::shouldReceive('raw')->once();

        $service = app(OtpVerificationService::class);
        $this->assertNull($service->resend($user));
        $this->assertGreaterThan(0, $service->resend($user));

        $this->assertDatabaseCount('otp_verifications', 1);
    }

    public function test_failed_resend_preserves_the_previous_code(): void
    {
        $user = User::factory()->unverified()->create();
        $previousOtp = $this->createOtp($user, '123456', now()->addMinutes(15));
        RateLimiter::clear('otp-resend:' . $user->id);
        Mail::shouldReceive('raw')->once()->andThrow(new TransportException('Private SMTP details'));

        try {
            app(OtpVerificationService::class)->resend($user);
            $this->fail('Expected mail delivery to fail.');
        } catch (TransportException) {
            $this->assertTrue(
                $previousOtp->fresh()->expires_at->isFuture(),
                'Expiry: ' . $previousOtp->fresh()->expires_at . '; now: ' . now(),
            );
        }

        $this->assertDatabaseCount('otp_verifications', 1);
    }

    private function createOtp(User $user, string $code, DateTimeInterface $expiresAt): OtpVerification
    {
        return $user->otpVerifications()->create([
            'code' => $code,
            'expires_at' => $expiresAt,
        ]);
    }
}
