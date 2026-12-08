<?php

namespace Tests\Feature;

use App\Livewire\Admin\BookingsPage;
use App\Livewire\Admin\EventsPage;
use App\Livewire\Admin\FacilitiesPage;
use App\Livewire\Public\BookingPage;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FacilityMaintenanceLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class BookingRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_rejects_an_overlap_but_allows_an_adjacent_reservation(): void
    {
        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createBooking($facility, $date, '15:00', '17:00');

        $this->bookingForm($facility, $date, '16:00', '18:00')
            ->call('submit')
            ->assertHasErrors(['date']);

        $this->bookingForm($facility, $date, '17:00', '18:00')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_cancelled_bookings_do_not_block_a_new_reservation(): void
    {
        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createBooking($facility, $date, '15:00', '17:00', 'cancelled');

        $this->bookingForm($facility, $date, '15:00', '17:00')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_booking_times_must_use_twenty_four_hour_hour_minute_format(): void
    {
        $facility = $this->createFacility();

        $this->bookingForm($facility, now()->addDay()->toDateString(), '3pm', '4pm')
            ->call('submit')
            ->assertHasErrors(['start_time', 'end_time'])
            ->assertSeeHtml('id="bookingStartTimeError"')
            ->assertSee('The start time field must match the format H:i.');

        $this->bookingForm($facility, now()->addDay()->toDateString(), '18:00', '17:00')
            ->call('submit')
            ->assertHasErrors(['end_time']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_form_displays_accessible_errors_for_invalid_fields(): void
    {
        Livewire::test(BookingPage::class)
            ->set('facility_id', null)
            ->set('date', '')
            ->set('start_time', '')
            ->set('end_time', '')
            ->set('purpose', 'invalid')
            ->set('expected_attendance', 0)
            ->set('contact_name', '')
            ->set('organisation', str_repeat('x', 151))
            ->set('contact_email', 'invalid')
            ->set('contact_phone', str_repeat('1', 31))
            ->set('notes', str_repeat('x', 1001))
            ->call('submit')
            ->assertHasErrors([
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
            ])
            ->assertSeeHtml('for="bookingFacility"')
            ->assertSeeHtml('id="bookingFacilityError"')
            ->assertSeeHtml('id="bookingDateError"')
            ->assertSeeHtml('id="bookingStartTimeError"')
            ->assertSeeHtml('id="bookingEndTimeError"')
            ->assertSeeHtml('id="bookingPurposeError"')
            ->assertSeeHtml('id="bookingAttendanceError"')
            ->assertSeeHtml('id="bookingContactNameError"')
            ->assertSeeHtml('id="bookingOrganisationError"')
            ->assertSeeHtml('id="bookingContactEmailError"')
            ->assertSeeHtml('id="bookingContactPhoneError"')
            ->assertSeeHtml('id="bookingNotesError"');
    }

    public function test_booking_and_event_scheduling_reject_past_dates(): void
    {
        $facility = $this->createFacility();
        $pastDate = now()->subDay()->toDateString();

        $this->bookingForm($facility, $pastDate, '15:00', '17:00')
            ->call('submit')
            ->assertHasErrors(['date']);

        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        $this->eventForm($facility, $pastDate, '15:00', '17:00')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_date']);

        $this->assertDatabaseCount('bookings', 0);
        $this->assertDatabaseCount('events', 0);
    }

    public function test_booking_rejects_a_maintenance_facility_and_lists_it_as_unavailable(): void
    {
        $facility = $this->createFacility('maintenance');
        $date = now()->addDay()->toDateString();

        $this->bookingForm($facility, $date, '15:00', '17:00')
            ->call('submit')
            ->assertHasErrors(['facility_id']);

        Livewire::test(BookingPage::class)
            ->assertSee('Under maintenance')
            ->assertSee('Unavailable');

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_booking_rejects_an_overlapping_event(): void
    {
        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createEvent($facility, $date, '15:00', '17:00');

        $this->bookingForm($facility, $date, '16:00', '18:00')
            ->call('submit')
            ->assertHasErrors(['date']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_event_scheduling_rejects_overlapping_bookings_and_maintenance(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'access_level' => 'full']);
        $this->actingAs($admin);

        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createBooking($facility, $date, '15:00', '17:00');

        $this->eventForm($facility, $date, '16:00', '18:00')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_date']);

        $maintenanceFacility = $this->createFacility('maintenance');

        $this->eventForm($maintenanceFacility, $date, '16:00', '18:00')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_facility_id']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_event_scheduling_rejects_an_overlapping_event(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createEvent($facility, $date, '15:00', '17:00');

        $this->eventForm($facility, $date, '16:00', '18:00')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_date']);

        $this->assertDatabaseCount('events', 1);
    }

    public function test_event_scheduling_rejects_invalid_time_format_and_order(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();

        $this->eventForm($facility, $date, '3pm', '4pm')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_start_time', 'new_end_time']);

        $this->eventForm($facility, $date, '18:00', '17:00')
            ->call('scheduleEvent')
            ->assertHasErrors(['new_end_time']);

        $this->assertDatabaseCount('events', 0);
    }

    public function test_weekly_schedule_counts_active_reservations_from_the_database(): void
    {
        $facility = $this->createFacility();
        $date = now()->startOfWeek()->addDays(3)->toDateString();
        $this->createBooking($facility, $date, '15:00', '17:00');
        $this->createBooking($facility, $date, '17:00', '18:00', 'cancelled');
        $this->createEvent($facility, $date, '18:00', '19:00');

        Livewire::test(BookingPage::class)
            ->assertSee('2 scheduled items this week');
    }

    public function test_booking_status_transitions_are_enforced(): void
    {
        $facility = $this->createFacility();
        $booking = $this->createBooking($facility, now()->addDay()->toDateString(), '15:00', '17:00');
        $this->actingAs(User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]));

        $component = Livewire::test(BookingsPage::class);
        $component->call('approve', $booking->id);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);

        $component->call('cancel', $booking->id);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);

        $component->call('approve', $booking->id)->assertHasErrors(['bookingStatus']);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'cancelled']);
    }

    public function test_approving_a_booking_rechecks_facility_availability(): void
    {
        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $booking = $this->createBooking($facility, $date, '15:00', '17:00');
        $this->createEvent($facility, $date, '15:00', '17:00');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        Livewire::test(BookingsPage::class)
            ->call('approve', $booking->id)
            ->assertHasErrors(['bookingStatus']);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'pending']);
    }

    public function test_bookings_only_admin_can_create_a_pending_booking_from_the_admin_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
            'name' => 'Booking Admin',
            'email' => 'booking-admin@example.com',
        ]);
        $this->actingAs($admin);

        $facility = $this->createFacility();
        $component = Livewire::test(BookingsPage::class)
            ->call('openCreateModal')
            ->assertSet('facility_id', $facility->id)
            ->assertSet('contact_name', 'Booking Admin')
            ->assertSet('contact_email', 'booking-admin@example.com')
            ->set('date', now()->addDay()->toDateString())
            ->set('start_time', '15:00')
            ->set('end_time', '17:00')
            ->set('purpose', 'training')
            ->set('contact_name', 'Community Coordinator')
            ->set('organisation', 'Community Sports Club')
            ->set('contact_email', 'coordinator@example.com')
            ->call('createBooking')
            ->assertHasNoErrors()
            ->assertSet('successMessage', 'Booking created successfully.');

        $booking = Booking::query()->firstOrFail();

        $this->assertSame('pending', $booking->status);
        $this->assertSame('200.00', $booking->amount);
        $this->assertSame($admin->id, $booking->user_id);
        $this->assertSame($facility->id, $booking->facility_id);
        $this->assertSame('Community Sports Club', $booking->organisation);
        $this->assertSame('coordinator@example.com', $booking->contact_email);
        $component->assertSet('status', 'All');
    }

    public function test_admin_booking_creation_rejects_conflicts_and_maintenance_facilities(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]));

        $facility = $this->createFacility();
        $date = now()->addDay()->toDateString();
        $this->createBooking($facility, $date, '15:00', '17:00');

        Livewire::test(BookingsPage::class)
            ->set('facility_id', $facility->id)
            ->set('date', $date)
            ->set('contact_name', 'Test Contact')
            ->set('contact_email', 'contact@example.com')
            ->call('createBooking')
            ->assertHasErrors(['date']);

        $maintenanceFacility = $this->createFacility('maintenance');

        Livewire::test(BookingsPage::class)
            ->set('facility_id', $maintenanceFacility->id)
            ->set('date', $date)
            ->set('contact_name', 'Test Contact')
            ->set('contact_email', 'contact@example.com')
            ->call('createBooking')
            ->assertHasErrors(['facility_id']);

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_facilities_with_history_cannot_be_deleted(): void
    {
        $facility = $this->createFacility();
        $this->createBooking($facility, now()->addDay()->toDateString(), '15:00', '17:00');
        $this->createEvent($facility, now()->addDays(2)->toDateString(), '15:00', '17:00');
        FacilityMaintenanceLog::create([
            'facility_id' => $facility->id,
            'task' => 'Inspection',
            'assigned_to' => 'Facilities team',
            'scheduled_at' => now()->addDay()->toDateString(),
            'status' => 'scheduled',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        Livewire::test(FacilitiesPage::class)
            ->call('deleteFacility', $facility->id)
            ->assertHasErrors(['facilityDeletion']);

        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('events', 1);
        $this->assertDatabaseCount('facility_maintenance_logs', 1);
    }

    public function test_database_restricts_deleting_facilities_with_related_records(): void
    {
        $bookingFacility = $this->createFacility();
        $this->createBooking($bookingFacility, now()->addDay()->toDateString(), '15:00', '17:00');
        $this->assertFacilityDeletionIsRestricted($bookingFacility);

        $eventFacility = $this->createFacility();
        $this->createEvent($eventFacility, now()->addDay()->toDateString(), '15:00', '17:00');
        $this->assertFacilityDeletionIsRestricted($eventFacility);

        $maintenanceFacility = $this->createFacility();
        FacilityMaintenanceLog::create([
            'facility_id' => $maintenanceFacility->id,
            'task' => 'Inspection',
            'assigned_to' => 'Facilities team',
            'scheduled_at' => now()->addDay()->toDateString(),
            'status' => 'scheduled',
        ]);
        $this->assertFacilityDeletionIsRestricted($maintenanceFacility);
    }

    public function test_facilities_without_history_can_be_deleted(): void
    {
        $facility = $this->createFacility();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'access_level' => 'full']));

        Livewire::test(FacilitiesPage::class)
            ->call('deleteFacility', $facility->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);
    }

    private function createFacility(string $status = 'operational'): Facility
    {
        return Facility::create([
            'name' => 'Test Facility',
            'slug' => (string) Str::uuid(),
            'type' => 'pitch',
            'description' => 'Facility for booking rule tests.',
            'capacity' => 1000,
            'hourly_rate' => 100,
            'status' => $status,
        ]);
    }

    private function createBooking(
        Facility $facility,
        string $date,
        string $startTime,
        string $endTime,
        string $status = 'pending',
    ): Booking {
        return Booking::create([
            'booking_ref' => 'BK-' . strtoupper(Str::random(8)),
            'facility_id' => $facility->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'purpose' => 'training',
            'contact_name' => 'Test User',
            'contact_email' => 'test@example.com',
            'amount' => 100,
            'status' => $status,
        ]);
    }

    private function createEvent(Facility $facility, string $date, string $startTime, string $endTime): Event
    {
        return Event::create([
            'title' => 'Test Event',
            'type' => 'community',
            'facility_id' => $facility->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => 'prep',
        ]);
    }

    private function bookingForm(Facility $facility, string $date, string $startTime, string $endTime)
    {
        return Livewire::test(BookingPage::class)
            ->set('facility_id', $facility->id)
            ->set('date', $date)
            ->set('start_time', $startTime)
            ->set('end_time', $endTime)
            ->set('contact_name', 'Test User')
            ->set('contact_email', 'test@example.com');
    }

    private function eventForm(Facility $facility, string $date, string $startTime, string $endTime)
    {
        return Livewire::test(EventsPage::class)
            ->set('new_title', 'Scheduled Test Event')
            ->set('new_type', 'community')
            ->set('new_facility_id', $facility->id)
            ->set('new_date', $date)
            ->set('new_start_time', $startTime)
            ->set('new_end_time', $endTime);
    }

    private function assertFacilityDeletionIsRestricted(Facility $facility): void
    {
        try {
            $facility->delete();
            $this->fail('Expected facility deletion to be restricted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
        }
    }
}
