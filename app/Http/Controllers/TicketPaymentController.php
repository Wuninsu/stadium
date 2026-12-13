<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\TicketReservation;
use App\Services\TicketPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use KenDeNigerian\PayZephyr\DataObjects\VerificationResponseDTO;
use KenDeNigerian\PayZephyr\Exceptions\PaymentException;

class TicketPaymentController
{
    public function callback(Request $request, TicketPaymentService $payments): RedirectResponse
    {
        $reference = $request->query('reference', $request->query('trxref'));

        if (! is_string($reference) || $reference === '') {
            return redirect()->route('events')->with('payment_error', 'We could not confirm the payment reference.');
        }

        $reservation = TicketReservation::query()
            ->where('payment_reference', $reference)
            ->firstOrFail();

        if ($reservation->payment_status === 'paid') {
            return $this->redirectToTicketPurchase($reservation);
        }

        if ($reservation->payment_status !== 'pending') {
            return redirect()->route('events')->with('payment_error', 'This payment is no longer awaiting confirmation.');
        }

        try {
            $verification = $payments->verify($reference);
        } catch (PaymentException $exception) {
            Log::error('Ticket payment verification failed.', [
                'reference' => $reference,
                'reservation_id' => $reservation->id,
                'exception' => $exception::class,
            ]);

            return redirect()->route('events')->with(
                'payment_error',
                'We could not confirm your payment yet. Your reservation is still being held; please try again shortly.',
            );
        }

        if ($verification->reference !== $reference) {
            Log::critical('Ticket payment verification returned a different reference.', [
                'reference' => $reference,
                'verified_reference' => $verification->reference,
                'reservation_id' => $reservation->id,
            ]);

            return redirect()->route('events')->with('payment_error', 'We could not confirm this payment. Please contact the stadium office.');
        }

        if ($verification->isSuccessful()) {
            if (! $this->matchesExpectedPayment($verification, $reservation)) {
                Log::critical('Ticket payment amount or currency did not match the reservation.', [
                    'reference' => $reference,
                    'reservation_id' => $reservation->id,
                    'expected_amount' => $reservation->payment_amount,
                    'verified_amount' => $verification->amountRequested(),
                    'expected_currency' => $reservation->payment_currency,
                    'verified_currency' => $verification->currency,
                ]);

                return redirect()->route('events')->with('payment_error', 'We could not confirm this payment. Please contact the stadium office.');
            }

            $confirmed = DB::transaction(function () use ($reservation): bool {
                Event::query()
                    ->whereKey($reservation->event_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedReservation = TicketReservation::query()
                    ->whereKey($reservation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedReservation->payment_status === 'paid') {
                    return true;
                }

                if ($lockedReservation->payment_status !== 'pending' || $lockedReservation->status !== 'reserved') {
                    return false;
                }

                $lockedReservation->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                ]);

                return true;
            });

            if (! $confirmed) {
                Log::critical('A successful ticket payment belongs to a closed reservation.', [
                    'reference' => $reference,
                    'reservation_id' => $reservation->id,
                ]);

                return redirect()->route('events')->with(
                    'payment_error',
                    'Payment was received, but this reservation has been closed. Please contact the stadium office.',
                );
            }

            return $this->redirectToTicketPurchase($reservation);
        }

        if ($verification->isFailed()) {
            DB::transaction(function () use ($reservation): void {
                Event::query()
                    ->whereKey($reservation->event_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedReservation = TicketReservation::query()
                    ->whereKey($reservation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedReservation->payment_status === 'pending') {
                    $lockedReservation->update([
                        'payment_status' => 'failed',
                        'status' => 'cancelled',
                    ]);
                }
            });

            return redirect()->route('events')->with('payment_error', 'Payment was not completed. No ticket was confirmed.');
        }

        return redirect()->route('events')->with(
            'payment_error',
            'Your payment is still processing. We have not confirmed the tickets yet.',
        );
    }

    private function matchesExpectedPayment(VerificationResponseDTO $verification, TicketReservation $reservation): bool
    {
        return strtoupper($verification->currency) === strtoupper((string) $reservation->payment_currency)
            && number_format($verification->amountRequested(), 2, '.', '') === number_format((float) $reservation->payment_amount, 2, '.', '');
    }

    private function redirectToTicketPurchase(TicketReservation $reservation): RedirectResponse
    {
        return redirect()->to(URL::signedRoute('tickets.purchase', [
            'reference' => $reservation->payment_reference,
        ]));
    }
}
