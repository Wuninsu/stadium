<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\EventChecklistItem;
use App\Models\Facility;
use App\Services\FacilitySchedule;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Validate;

class EventsPage extends AdminPage
{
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
        Event::whereKey($eventId)->delete();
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

        $nextEvent = Event::where('date', '>=', now()->toDateString())->orderBy('date')->orderBy('start_time')->first();

        return view('livewire.admin.events-page', [
            'weeks' => $weeks,
            'monthLabel' => $first->format('F Y'),
            'events' => Event::with('facility')->orderBy('date')->get(),
            'facilities' => Facility::orderBy('id')->get(),
            'nextEvent' => $nextEvent,
            'checklistItems' => $nextEvent?->checklistItems ?? collect(),
        ])->layout('layouts.app', [
            'title' => 'Events & Fixtures',
            'searchPlaceholder' => 'Search events, fixtures…',
        ]);
    }
}
