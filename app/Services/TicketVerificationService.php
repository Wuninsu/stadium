<?php

namespace App\Services;

use App\Models\Event;
use App\Models\TicketReservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TicketVerificationService
{
    public function verify(string $ticketCode, User $staff): array
    {
        $reservation = $this->findReservation(trim($ticketCode));

        if (! $reservation) {
            return $this->invalidResult();
        }

        return DB::transaction(function () use ($reservation, $staff): array {
            if (! Event::query()->whereKey($reservation->event_id)->lockForUpdate()->exists()) {
                return $this->invalidResult();
            }

            $lockedReservation = TicketReservation::query()
                ->with('checkedInBy')
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedReservation
                || $lockedReservation->status !== 'reserved'
                || $lockedReservation->payment_status !== 'paid') {
                return $this->invalidResult();
            }

            if ($lockedReservation->checked_in_at) {
                return $this->reservationResult(
                    $lockedReservation,
                    'already_checked_in',
                    'This ticket has already been checked in.',
                );
            }

            $lockedReservation->update([
                'checked_in_at' => now(),
                'checked_in_by' => $staff->id,
            ]);

            return $this->reservationResult(
                $lockedReservation->fresh('checkedInBy'),
                'checked_in',
                'Ticket verified. Check-in complete.',
            );
        });
    }

    private function findReservation(string $ticketCode): ?TicketReservation
    {
        if ($ticketCode === '') {
            return null;
        }

        if (filter_var($ticketCode, FILTER_VALIDATE_URL)) {
            $request = Request::create($ticketCode, 'GET');

            if (! URL::hasValidSignature($request)) {
                return null;
            }

            try {
                $route = Route::getRoutes()->match($request);
            } catch (MethodNotAllowedHttpException|NotFoundHttpException) {
                return null;
            }

            if ($route->getName() !== 'tickets.purchase') {
                return null;
            }

            return TicketReservation::query()
                ->where('payment_reference', $route->parameter('reference'))
                ->first();
        }

        return TicketReservation::query()
            ->where('reservation_ref', $ticketCode)
            ->orWhere('payment_reference', $ticketCode)
            ->first();
    }

    private function invalidResult(): array
    {
        return [
            'status' => 'invalid',
            'message' => 'No valid, paid ticket was found for that code.',
        ];
    }

    private function reservationResult(TicketReservation $reservation, string $status, string $message): array
    {
        return [
            'status' => $status,
            'message' => $message,
            'reservation_ref' => $reservation->reservation_ref,
            'event' => $reservation->event()->value('title'),
            'quantity' => $reservation->quantity,
            'checked_in_at' => $reservation->checked_in_at?->toIso8601String(),
            'checked_in_by' => $reservation->checkedInBy?->name,
        ];
    }
}
