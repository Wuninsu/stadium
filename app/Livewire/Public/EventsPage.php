<?php

namespace App\Livewire\Public;

use App\Models\Event;
use App\Models\TicketReservation;
use App\Services\TicketPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use KenDeNigerian\PayZephyr\Exceptions\PaymentException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class EventsPage extends Component
{
    use WithPagination;

    #[Url]
    public string $filter = 'All';

    #[Url]
    public string $search = '';

    public ?int $reservationEventId = null;

    public string $reservationName = '';

    public string $reservationEmail = '';

    public int $reservationQuantity = 1;

    public ?string $reservationReference = null;

    protected array $categoryMap = [
        'Football' => ['league_fixture', 'tournament'],
        'Athletics' => ['athletics', 'youth'],
        'Community' => ['community'],
    ];

    public function setFilter(string $filter)
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openTicketReservation(int $eventId): void
    {
        $event = Event::withSum('activeTicketReservations as reserved_tickets', 'quantity')->findOrFail($eventId);

        $this->resetValidation();
        $this->reservationEventId = $event->id;
        $this->reservationName = auth()->user()?->name ?? '';
        $this->reservationEmail = auth()->user()?->email ?? '';
        $this->reservationQuantity = 1;
        $this->reservationReference = null;

        if (! $this->canReserveTickets($event)) {
            $this->addError('reservationQuantity', 'Tickets are no longer available for this event.');
        }

        $this->dispatch('show-modal', id: 'ticketReservationModal');
    }

    public function reserveTickets()
    {
        $validated = $this->validate([
            'reservationEventId' => 'required|integer|exists:events,id',
            'reservationName' => 'required|string|max:150',
            'reservationEmail' => 'required|email|max:255',
            'reservationQuantity' => 'required|integer|min:1|max:10',
        ]);

        $rateLimitKey = 'ticket-reservation:'.hash(
            'sha256',
            $validated['reservationEventId'].'|'.strtolower($validated['reservationEmail']).'|'.request()->ip(),
        );

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $this->addError('reservationEmail', 'Too many reservation attempts. Please try again in a minute.');

            return;
        }

        $reservation = DB::transaction(function () use ($validated): TicketReservation {
            $event = Event::query()
                ->whereKey($validated['reservationEventId'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($event->date->lt(today()) || $event->ticket_status === 'sold_out') {
                throw ValidationException::withMessages([
                    'reservationQuantity' => 'Ticket reservations are closed for this event.',
                ]);
            }

            $reservedTickets = (int) TicketReservation::query()
                ->where('event_id', $event->id)
                ->where('status', 'reserved')
                ->sum('quantity');

            if ($event->capacity !== null) {
                $availableTickets = max(0, $event->capacity - $event->tickets_sold - $reservedTickets);

                if ($validated['reservationQuantity'] > $availableTickets) {
                    throw ValidationException::withMessages([
                        'reservationQuantity' => $availableTickets === 0
                            ? 'This event is full.'
                            : "Only {$availableTickets} tickets remain.",
                    ]);
                }
            }

            $isPaidEvent = (float) ($event->ticket_price ?? 0) > 0;

            return TicketReservation::create([
                'event_id' => $event->id,
                'user_id' => auth()->id(),
                'reservation_ref' => TicketReservation::generateReference(),
                'contact_name' => trim($validated['reservationName']),
                'contact_email' => strtolower(trim($validated['reservationEmail'])),
                'quantity' => $validated['reservationQuantity'],
                'status' => 'reserved',
                'payment_reference' => $isPaidEvent ? 'TKT-'.Str::uuid() : null,
                'payment_amount' => $isPaidEvent
                    ? round((float) $event->ticket_price * $validated['reservationQuantity'], 2)
                    : null,
                'payment_currency' => $isPaidEvent ? config('payments.currency.default', 'GHS') : null,
                'payment_status' => $isPaidEvent ? 'pending' : 'not_required',
            ]);
        });

        RateLimiter::hit($rateLimitKey, 60);

        if ($reservation->payment_status === 'pending') {
            try {
                $checkout = app(TicketPaymentService::class)->checkout($reservation);
                $this->redirect($checkout->getTargetUrl());

                return;
            } catch (PaymentException $exception) {
                $reservation->update([
                    'payment_status' => 'failed',
                    'status' => 'cancelled',
                ]);

                Log::error('Ticket checkout could not be initialized.', [
                    'reference' => $reservation->payment_reference,
                    'reservation_id' => $reservation->id,
                    'exception' => $exception::class,
                ]);

                $this->addError('reservationEmail', 'Online payment could not be started. Please try again later.');

                return;
            }
        }

        $this->reservationReference = $reservation->reservation_ref;
        $this->reset(['reservationEventId', 'reservationName', 'reservationEmail', 'reservationQuantity']);
        $this->dispatch('hide-modal', id: 'ticketReservationModal');
    }

    public function render()
    {
        $query = Event::with('facility')->orderBy('date');

        if ($this->filter !== 'All' && isset($this->categoryMap[$this->filter])) {
            $query->whereIn('type', $this->categoryMap[$this->filter]);
        }

        if ($this->search !== '') {
            $query->where('title', 'like', '%'.$this->search.'%');
        }

        return view('livewire.public.events-page', [
            'events' => $query->withSum('activeTicketReservations as reserved_tickets', 'quantity')->paginate(6),
            'reservationEvent' => $this->reservationEventId
                ? Event::withSum('activeTicketReservations as reserved_tickets', 'quantity')->find($this->reservationEventId)
                : null,
        ])->layout('layouts.main', ['title' => 'Fixtures & Events']);
    }

    private function canReserveTickets(Event $event): bool
    {
        if ($event->date->lt(today()) || $event->ticket_status === 'sold_out') {
            return false;
        }

        if ($event->capacity === null) {
            return true;
        }

        $reservedTickets = (int) ($event->reserved_tickets ?? 0);

        return $event->tickets_sold + $reservedTickets < $event->capacity;
    }
}
