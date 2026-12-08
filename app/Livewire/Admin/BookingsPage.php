<?php

namespace App\Livewire\Admin;

use App\Models\Booking;
use App\Models\Facility;
use App\Services\FacilitySchedule;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\WithPagination;

class BookingsPage extends AdminPage
{
    use WithPagination;

    protected string $accessArea = 'bookings';

    #[Url]
    public string $status = 'All';

    #[Url]
    public string $search = '';

    #[Validate('required|exists:facilities,id')]
    public ?int $facility_id = null;

    #[Validate('required|date|after_or_equal:today')]
    public string $date = '';

    #[Validate('required|date_format:H:i')]
    public string $start_time = '15:00';

    #[Validate('required|date_format:H:i|after:start_time')]
    public string $end_time = '17:00';

    #[Validate('required|in:league_fixture,training,community_event,private_function')]
    public string $purpose = 'league_fixture';

    #[Validate('nullable|integer|min:1')]
    public ?int $expected_attendance = null;

    #[Validate('required|string|max:150')]
    public string $contact_name = '';

    #[Validate('nullable|string|max:150')]
    public string $organisation = '';

    #[Validate('required|email')]
    public string $contact_email = '';

    #[Validate('nullable|string|max:30')]
    public string $contact_phone = '';

    #[Validate('nullable|string|max:1000')]
    public string $notes = '';

    public ?string $successMessage = null;

    public function setStatus(string $status)
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetCreateBookingForm();
        $this->date = now()->toDateString();
        $this->facility_id = Facility::query()
            ->where('status', 'operational')
            ->orderBy('id')
            ->value('id');
        $this->contact_name = auth()->user()->name;
        $this->contact_email = auth()->user()->email;
        $this->organisation = auth()->user()->organisation ?? '';
        $this->dispatch('show-modal', id: 'createBookingModal');
    }

    public function createBooking(): void
    {
        $validated = $this->validate();

        DB::transaction(function () use ($validated) {
            $facility = Facility::query()
                ->whereKey($validated['facility_id'])
                ->lockForUpdate()
                ->firstOrFail();

            app(FacilitySchedule::class)->assertAvailable(
                $facility,
                $validated['date'],
                $validated['start_time'],
                $validated['end_time'],
                'facility_id',
                'date',
            );

            $start = \Carbon\Carbon::parse($validated['start_time']);
            $end = \Carbon\Carbon::parse($validated['end_time']);
            $hours = max(1, $start->diffInMinutes($end) / 60);

            Booking::create([
                'booking_ref' => Booking::generateReference(),
                'user_id' => auth()->id(),
                'facility_id' => $facility->id,
                'organisation' => $validated['organisation'] ?: null,
                'date' => $validated['date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'purpose' => $validated['purpose'],
                'expected_attendance' => $validated['expected_attendance'],
                'contact_name' => $validated['contact_name'],
                'contact_email' => $validated['contact_email'],
                'contact_phone' => $validated['contact_phone'] ?: null,
                'notes' => $validated['notes'] ?: null,
                'amount' => round($facility->hourly_rate * $hours, 2),
                'status' => 'pending',
            ]);
        });

        $this->resetCreateBookingForm();
        $this->status = 'All';
        $this->search = '';
        $this->resetPage();
        $this->successMessage = 'Booking created successfully.';
        $this->dispatch('hide-modal', id: 'createBookingModal');
    }

    private function resetCreateBookingForm(): void
    {
        $this->reset([
            'facility_id',
            'date',
            'start_time',
            'end_time',
            'purpose',
            'expected_attendance',
            'contact_name',
            'organisation',
            'contact_email',
            'contact_phone',
            'notes',
        ]);
        $this->resetValidation();
        $this->successMessage = null;
    }

    public ?int $viewingId = null;

    public function view(int $bookingId)
    {
        $this->viewingId = $bookingId;
        $this->dispatch('show-modal', id: 'bookingModal');
    }

    public function approve(int $bookingId)
    {
        $this->resetValidation('bookingStatus');

        $transitioned = DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if (! $booking->canTransitionTo('confirmed')) {
                return false;
            }

            $facility = Facility::query()
                ->whereKey($booking->facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            app(FacilitySchedule::class)->assertAvailable(
                $facility,
                $booking->date->toDateString(),
                $booking->start_time,
                $booking->end_time,
                'bookingStatus',
                'bookingStatus',
                $booking->id,
            );

            $booking->update(['status' => 'confirmed']);

            return true;
        });

        if (! $transitioned) {
            $this->addError('bookingStatus', 'Only pending bookings can be confirmed.');
        }
    }

    public function cancel(int $bookingId)
    {
        $this->resetValidation('bookingStatus');

        $transitioned = DB::transaction(function () use ($bookingId) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($bookingId);

            if (! $booking->canTransitionTo('cancelled')) {
                return false;
            }

            $booking->update(['status' => 'cancelled']);

            return true;
        });

        if (! $transitioned) {
            $this->addError('bookingStatus', 'Only pending or confirmed bookings can be cancelled.');
        }
    }

    public function render()
    {
        $base = Booking::query();

        $counts = [
            'All' => (clone $base)->count(),
            'Pending' => (clone $base)->where('status', 'pending')->count(),
            'Confirmed' => (clone $base)->where('status', 'confirmed')->count(),
            'Cancelled' => (clone $base)->where('status', 'cancelled')->count(),
        ];

        $query = Booking::with('facility')->latest('date');

        if ($this->status !== 'All') {
            $query->where('status', strtolower($this->status));
        }

        if ($this->search !== '') {
            $query->where(function ($q) {
                $q->where('booking_ref', 'like', '%' . $this->search . '%')
                    ->orWhere('organisation', 'like', '%' . $this->search . '%')
                    ->orWhere('contact_name', 'like', '%' . $this->search . '%');
            });
        }

        return view('livewire.admin.bookings-page', [
            'bookings' => $query->paginate(10),
            'viewing' => $this->viewingId ? Booking::with('facility')->find($this->viewingId) : null,
            'counts' => $counts,
            'bookingAmount' => (float) Booking::whereIn('status', ['pending', 'confirmed'])->sum('amount'),
            'facilities' => Facility::orderBy('id')->get(),
        ])->layout('layouts.app', [
            'title' => 'Bookings',
            'searchPlaceholder' => 'Search booking, organisation…',
        ]);
    }
}
