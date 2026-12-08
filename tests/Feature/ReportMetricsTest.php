<?php

namespace Tests\Feature;

use App\Livewire\Admin\DashboardPage;
use App\Livewire\Admin\ReportsPage;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ReportMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_distinguish_booking_amounts_ticket_counts_and_scheduled_events(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $facility = $this->createFacility();
        $date = now()->subMonthNoOverflow()->startOfMonth()->addDay()->toDateString();
        $this->createBooking($facility, $date, '1000.25', 'pending');
        $this->createBooking($facility, $date, '1000.50', 'confirmed');
        $this->createBooking($facility, $date, '5000.00', 'cancelled');

        $this->createEvent($facility, 'Priced Event One', $date, 2, '50.00');
        $this->createEvent($facility, 'Priced Event Two', $date, 3, '10.00');
        $this->createEvent($facility, 'Unpriced Event', $date, 4, null);

        Livewire::test(ReportsPage::class)
            ->assertSee('Booking amounts include pending and confirmed reservations')
            ->assertSee('Non-cancelled booking amount')
            ->assertSee('2,000.75')
            ->assertSee('Average booking amount')
            ->assertSee('1,000.38')
            ->assertSeeHtml('<div class="stat-value">9</div><div class="stat-label">Recorded tickets sold</div>')
            ->assertSeeHtml('<div class="stat-value">3</div><div class="stat-label">Events scheduled</div>')
            ->assertSee('Events by estimated ticket value')
            ->assertSee('100.00')
            ->assertSee('30.00')
            ->assertSee('Not priced')
            ->assertDontSee('Total revenue')
            ->assertDontSee('Total attendance')
            ->assertDontSee('Events hosted');
    }

    public function test_dashboard_booking_amounts_and_counts_exclude_cancelled_bookings(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $facility = $this->createFacility();
        $date = now()->toDateString();
        $this->createBooking($facility, $date, '1000.00', 'pending');
        $this->createBooking($facility, $date, '2000.00', 'confirmed');
        $this->createBooking($facility, $date, '9000.00', 'cancelled');

        Livewire::test(DashboardPage::class)
            ->assertSee('Active bookings this month')
            ->assertSeeHtml('<span data-count="2">0</span>')
            ->assertSee('Booking amount this month')
            ->assertSeeHtml('<span data-count="3000">0</span>')
            ->assertSee('Not reconciled against payments')
            ->assertSee('Active bookings by facility')
            ->assertDontSee('Revenue this month');
    }

    private function createFacility(): Facility
    {
        return Facility::create([
            'name' => 'Report Test Facility',
            'slug' => (string) Str::uuid(),
            'type' => 'pitch',
            'description' => 'Facility for report metric tests.',
            'capacity' => 1000,
            'hourly_rate' => 100,
            'status' => 'operational',
        ]);
    }

    private function createBooking(Facility $facility, string $date, string $amount, string $status): Booking
    {
        return Booking::create([
            'booking_ref' => 'BK-' . strtoupper(Str::random(8)),
            'facility_id' => $facility->id,
            'date' => $date,
            'start_time' => '15:00',
            'end_time' => '17:00',
            'purpose' => 'training',
            'contact_name' => 'Report Test User',
            'contact_email' => 'report@example.com',
            'amount' => $amount,
            'status' => $status,
        ]);
    }

    private function createEvent(
        Facility $facility,
        string $title,
        string $date,
        int $ticketsSold,
        ?string $ticketPrice,
    ): Event {
        return Event::create([
            'title' => $title,
            'type' => 'community',
            'facility_id' => $facility->id,
            'date' => $date,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'capacity' => 1000,
            'tickets_sold' => $ticketsSold,
            'ticket_price' => $ticketPrice,
            'status' => 'confirmed',
            'ticket_status' => 'open',
        ]);
    }
}
