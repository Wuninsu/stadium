<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TicketReservation;
use Illuminate\Support\Facades\DB;

class TicketReservationAdminService
{
    public function cancel(int $reservationId): string
    {
        return DB::transaction(function () use ($reservationId): string {
            $reservation = TicketReservation::query()->findOrFail($reservationId);

            Event::query()
                ->whereKey($reservation->event_id)
                ->lockForUpdate()
                ->firstOrFail();

            $reservation = TicketReservation::query()
                ->whereKey($reservationId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($reservation->status !== 'reserved') {
                return 'already_cancelled';
            }

            if ($reservation->payment_status === 'paid') {
                return 'paid';
            }

            $reservation->update(['status' => 'cancelled']);

            return 'cancelled';
        });
    }
}
