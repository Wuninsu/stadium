<?php

namespace App\Services;

use App\Models\TicketReservation;
use Illuminate\Http\RedirectResponse;
use KenDeNigerian\PayZephyr\DataObjects\VerificationResponseDTO;
use KenDeNigerian\PayZephyr\Facades\Payment;

class TicketPaymentService
{
    public function checkout(TicketReservation $reservation): RedirectResponse
    {
        return Payment::amount((float) $reservation->payment_amount)
            ->currency((string) $reservation->payment_currency)
            ->email($reservation->contact_email)
            ->reference((string) $reservation->payment_reference)
            ->callback(route('events.tickets.payment.callback'))
            ->description('Event tickets: '.$reservation->event->title)
            ->metadata([
                'reservation_ref' => $reservation->reservation_ref,
                'event_id' => $reservation->event_id,
                'quantity' => $reservation->quantity,
            ])
            ->idempotency((string) $reservation->payment_reference)
            ->redirect();
    }

    public function verify(string $reference): VerificationResponseDTO
    {
        return Payment::verify($reference);
    }
}
