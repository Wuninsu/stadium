<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\EventChecklistItem;
use App\Models\Facility;
use App\Models\TicketReservation;
use App\Services\FacilitySchedule;
use App\Services\TicketReservationAdminService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class EventsPage extends AdminPage
{
    use WithFileUploads;

    public int $month;

    public int $year;

    #[Validate('required|string|max:150', as: 'event name')]
    public string $new_title = '';

    #[Validate('required|in:league_fixture,athletics,tournament,youth,community', as: 'type')]
    public string $new_type = 'community';

    // Untyped so an empty <select>/number input ('') doesn't hit a TypeError.
    #[Validate('required|exists:facilities,id', as: 'facility')]
    public $new_facility_id = '';

    #[Validate('required|date_format:Y-m-d|after_or_equal:today', as: 'date')]
    public string $new_date = '';

    #[Validate('required|date_format:H:i', as: 'start time')]
    public string $new_start_time = '10:00';

    #[Validate('required|date_format:H:i|after:new_start_time', as: 'end time')]
    public string $new_end_time = '13:00';

    #[Validate('nullable|integer|min:1', as: 'expected attendance')]
    public $new_expected_attendance = '';

    #[Validate('nullable|numeric|min:0', as: 'ticket price')]
    public $new_ticket_price = '';

    public ?int $ticketReservationEventId = null;

    public ?string $ticketReservationNotice = null;

    public ?int $posterEventId = null;

    public ?TemporaryUploadedFile $posterImage = null;

    public function mount()
    {
        $this->month = now()->month;
        $this->year = now()->year;
    }

    public function prevMonth()
    {
        $cursor = CarbonImmutable::create($this->year, $this->month, 1)->subMonth();
        $this->month = $cursor->month;
        $this->year = $cursor->year;
    }

    public function nextMonth()
    {
        $cursor = CarbonImmutable::create($this->year, $this->month, 1)->addMonth();
        $this->month = $cursor->month;
        $this->year = $cursor->year;
    }

    public function scheduleEvent()
    {
        $this->validate();

        DB::transaction(function () {
            $facility = Facility::query()
                ->whereKey($this->new_facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            app(FacilitySchedule::class)->assertAvailable(
                $facility,
                $this->new_date,
                $this->new_start_time,
                $this->new_end_time,
                'new_facility_id',
                'new_date',
            );

            Event::create([
                'title' => $this->new_title,
                'type' => $this->new_type,
                'facility_id' => $facility->id,
                'date' => $this->new_date,
                'start_time' => $this->new_start_time,
                'end_time' => $this->new_end_time,
                'expected_attendance' => $this->new_expected_attendance === '' ? null : $this->new_expected_attendance,
                'ticket_price' => $this->new_ticket_price === '' ? null : $this->new_ticket_price,
                'capacity' => $facility->capacity,
                'status' => 'prep',
                'ticket_status' => 'open',
            ]);
        });

        $this->resetEventForm();
        $this->dispatch('hide-modal', id: 'newEventModal');
    }

    public function openScheduleModal()
    {
        $this->resetEventForm();
        $this->dispatch('show-modal', id: 'newEventModal');
    }

    public function setEventStatus(int $eventId, string $status)
    {
        if (in_array($status, ['prep', 'confirmed'], true)) {
            Event::whereKey($eventId)->update(['status' => $status]);
        }
    }

    public function deleteEvent(int $eventId)
    {
        $event = Event::findOrFail($eventId);
        $posterPath = $event->poster_path;
        $event->delete();

        if ($posterPath !== null && str_starts_with($posterPath, 'event-posters/')) {
            if (! Storage::disk('public')->delete($posterPath)) {
                throw new \RuntimeException('The event was deleted, but its poster file could not be removed.');
            }
        }
    }

    public function openEventPosterEditor(int $eventId): void
    {
        Event::findOrFail($eventId);

        $this->resetValidation();
        $this->posterEventId = $eventId;
        $this->posterImage = null;
        $this->dispatch('show-modal', id: 'eventPosterModal');
    }

    public function saveEventPoster(): void
    {
        $validated = $this->validate([
            'posterEventId' => 'required|integer|exists:events,id',
            'posterImage' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $event = Event::findOrFail($validated['posterEventId']);
        $oldPosterPath = $event->poster_path;
        $newPosterPath = $this->posterImage->storePublicly('event-posters', 'public');

        if (! is_string($newPosterPath)) {
            throw new \RuntimeException('The event poster could not be saved.');
        }

        $event->update(['poster_path' => $newPosterPath]);

        if ($oldPosterPath !== null && str_starts_with($oldPosterPath, 'event-posters/')) {
            if (! Storage::disk('public')->delete($oldPosterPath)) {
                throw new \RuntimeException('The new event poster was saved, but the previous poster could not be removed.');
            }
        }

        $this->posterImage = null;
        $this->dispatch('hide-modal', id: 'eventPosterModal');
    }

    public function removeEventPoster(): void
    {
        $event = Event::findOrFail($this->posterEventId);
        $oldPosterPath = $event->poster_path;

        if ($oldPosterPath === null) {
            return;
        }

        $event->update(['poster_path' => null]);

        if (str_starts_with($oldPosterPath, 'event-posters/')) {
            if (! Storage::disk('public')->delete($oldPosterPath)) {
                throw new \RuntimeException('The event poster was removed from the event, but its stored file could not be deleted.');
            }
        }

        $this->posterImage = null;
    }

    public function openTicketReservations(int $eventId): void
    {
        Event::findOrFail($eventId);
        $this->ticketReservationEventId = $eventId;
        $this->ticketReservationNotice = null;
        $this->dispatch('show-modal', id: 'ticketReservationsModal');
    }

    public function cancelTicketReservation(int $reservationId): void
    {
        $result = app(TicketReservationAdminService::class)->cancel($reservationId);

        $this->ticketReservationNotice = match ($result) {
            'cancelled' => 'Reservation cancelled and tickets returned to availability.',
            'paid' => 'Paid reservations cannot be cancelled until a refund has been processed.',
            default => 'This reservation was already cancelled.',
        };
    }

    protected function resetEventForm(): void
    {
        $this->resetValidation();
        $this->reset(['new_title', 'new_type', 'new_facility_id', 'new_date', 'new_start_time', 'new_end_time', 'new_expected_attendance', 'new_ticket_price']);
    }

    public function toggleChecklistItem(int $itemId)
    {
        $item = EventChecklistItem::find($itemId);
        $item?->update(['is_done' => ! $item->is_done]);
    }

    public function render()
    {
        $first = CarbonImmutable::create($this->year, $this->month, 1);
        $gridStart = $first->startOfWeek(CarbonImmutable::SUNDAY);
        $gridEnd = $first->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);

        $eventsByDay = Event::whereBetween('date', [$gridStart->toDateString(), $gridEnd->toDateString()])
            ->get()
            ->groupBy(fn ($event) => $event->date->toDateString());

        $weeks = [];
        $cursor = $gridStart;
        while ($cursor <= $gridEnd) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = [
                    'date' => $cursor,
                    'inMonth' => $cursor->month === $this->month,
                    'events' => $eventsByDay->get($cursor->toDateString(), collect()),
                ];
                $cursor = $cursor->addDay();
            }
            $weeks[] = $week;
        }

        $nextEvent = Event::withSum('activeTicketReservations as reserved_tickets', 'quantity')
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->first();

        return view('livewire.admin.events-page', [
            'weeks' => $weeks,
            'monthLabel' => $first->format('F Y'),
            'events' => Event::with('facility')
                ->withSum('activeTicketReservations as reserved_tickets', 'quantity')
                ->orderBy('date')
                ->get(),
            'facilities' => Facility::orderBy('id')->get(),
            'nextEvent' => $nextEvent,
            'checklistItems' => $nextEvent?->checklistItems ?? collect(),
            'ticketReservationEvent' => $this->ticketReservationEventId
                ? Event::find($this->ticketReservationEventId)
                : null,
            'posterEvent' => $this->posterEventId
                ? Event::find($this->posterEventId)
                : null,
            'ticketReservations' => $this->ticketReservationEventId
                ? TicketReservation::query()
                    ->where('event_id', $this->ticketReservationEventId)
                    ->where('status', 'reserved')
                    ->orderByDesc('created_at')
                    ->get()
                : collect(),
        ])->layout('layouts.app', [
            'title' => 'Events & Fixtures',
            'searchPlaceholder' => 'Search events, fixtures…',
        ]);
    }
}
