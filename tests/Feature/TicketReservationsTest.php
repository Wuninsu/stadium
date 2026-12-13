<?php

namespace Tests\Feature;

use App\Livewire\Admin\EventsPage as AdminEventsPage;
use App\Livewire\Admin\TicketTrackingPage;
use App\Livewire\Public\EventsPage as PublicEventsPage;
use App\Models\Event;
use App\Models\Facility;
use App\Models\TicketReservation;
use App\Models\User;
use App\Services\TicketPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use KenDeNigerian\PayZephyr\DataObjects\VerificationResponseDTO;
use Livewire\Livewire;
use Tests\TestCase;

class TicketReservationsTest extends TestCase
{
    use RefreshDatabase;

    private int $facilityCount = 0;

    public function test_guest_can_reserve_multiple_tickets_without_charging_or_incrementing_sales(): void
    {
        $event = $this->createEvent(capacity: 10, ticketsSold: 4, ticketPrice: null);

        $component = Livewire::test(PublicEventsPage::class)
            ->call('openTicketReservation', $event->id)
            ->set('reservationName', 'Ama Mensah')
            ->set('reservationEmail', 'ama@example.com')
            ->set('reservationQuantity', 3)
            ->call('reserveTickets')
            ->assertHasNoErrors();

        $reservation = TicketReservation::query()->sole();

        $this->assertSame(3, $reservation->quantity);
        $this->assertSame('ama@example.com', $reservation->contact_email);
        $this->assertSame(4, $event->fresh()->tickets_sold);
        $component->assertSee($reservation->reservation_ref);

        Livewire::test(PublicEventsPage::class)
            ->assertSee('7 going');
    }

    public function test_paid_ticket_reservation_starts_checkout_for_the_total_price(): void
    {
        $event = $this->createEvent(capacity: 10);
        $payments = \Mockery::mock(TicketPaymentService::class);
        $payments->shouldReceive('checkout')
            ->once()
            ->with(\Mockery::on(fn (TicketReservation $reservation): bool => (float) $reservation->payment_amount === 75.0
                && $reservation->payment_currency === config('payments.currency.default')
                && $reservation->payment_status === 'pending'))
            ->andReturn(redirect()->away('https://checkout.example/pay'));
        $this->app->instance(TicketPaymentService::class, $payments);

        Livewire::test(PublicEventsPage::class)
            ->call('openTicketReservation', $event->id)
            ->set('reservationName', 'Ama Mensah')
            ->set('reservationEmail', 'ama@example.com')
            ->set('reservationQuantity', 3)
            ->call('reserveTickets')
            ->assertRedirect('https://checkout.example/pay');

        $this->assertDatabaseHas('ticket_reservations', [
            'event_id' => $event->id,
            'payment_amount' => 75,
            'payment_status' => 'pending',
            'status' => 'reserved',
        ]);
    }

    public function test_successful_payment_callback_confirms_only_a_matching_payment(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $payments = \Mockery::mock(TicketPaymentService::class);
        $payments->shouldReceive('verify')->once()->with($reservation->payment_reference)->andReturn(
            new VerificationResponseDTO(
                reference: $reservation->payment_reference,
                status: 'success',
                amount: 75,
                currency: 'GHS',
                provider: 'paystack',
            ),
        );
        $this->app->instance(TicketPaymentService::class, $payments);

        $this->get(route('events.tickets.payment.callback', ['reference' => $reservation->payment_reference]))
            ->assertRedirect(URL::signedRoute('tickets.purchase', ['reference' => $reservation->payment_reference]));

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'payment_status' => 'paid',
            'status' => 'reserved',
        ]);

        $this->get(route('tickets.purchase', ['reference' => $reservation->payment_reference]))
            ->assertForbidden();

        $this->get(URL::signedRoute('tickets.purchase', ['reference' => $reservation->payment_reference]))
            ->assertOk()
            ->assertSee($event->title)
            ->assertSee($reservation->reservation_ref)
            ->assertSee('Payment successful')
            ->assertSee('75.00')
            ->assertSee('Show this QR at the gate')
            ->assertSee('Download ticket PDF')
            ->assertSee('Go to home')
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertDontSeeHtml('<nav')
            ->assertDontSeeHtml('<footer');

        $this->get(route('tickets.purchase.download', ['reference' => $reservation->payment_reference]))
            ->assertForbidden();

        $pdf = $this->get(URL::signedRoute('tickets.purchase.download', ['reference' => $reservation->payment_reference]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="stadium-ticket-'.$reservation->reservation_ref.'.pdf"');

        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_successful_payment_callback_rejects_an_amount_mismatch(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $payments = \Mockery::mock(TicketPaymentService::class);
        $payments->shouldReceive('verify')->once()->andReturn(
            new VerificationResponseDTO(
                reference: $reservation->payment_reference,
                status: 'success',
                amount: 74,
                currency: 'GHS',
                provider: 'paystack',
            ),
        );
        $this->app->instance(TicketPaymentService::class, $payments);

        $this->get(route('events.tickets.payment.callback', ['reference' => $reservation->payment_reference]))
            ->assertRedirect(route('events'))
            ->assertSessionHas('payment_error');

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'payment_status' => 'pending',
            'status' => 'reserved',
        ]);
    }

    public function test_ticket_purchase_page_is_not_available_before_payment_is_confirmed(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);

        $this->get(route('tickets.purchase', ['reference' => $reservation->payment_reference]))
            ->assertForbidden();

        $this->get(URL::signedRoute('tickets.purchase', ['reference' => $reservation->payment_reference]))
            ->assertNotFound();
    }

    public function test_failed_payment_callback_releases_the_reservation(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $payments = \Mockery::mock(TicketPaymentService::class);
        $payments->shouldReceive('verify')->once()->andReturn(
            new VerificationResponseDTO(
                reference: $reservation->payment_reference,
                status: 'failed',
                amount: 75,
                currency: 'GHS',
                provider: 'paystack',
            ),
        );
        $this->app->instance(TicketPaymentService::class, $payments);

        $this->get(route('events.tickets.payment.callback', ['reference' => $reservation->payment_reference]))
            ->assertRedirect(route('events'))
            ->assertSessionHas('payment_error');

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'payment_status' => 'failed',
            'status' => 'cancelled',
        ]);
    }

    public function test_reservations_cannot_exceed_event_capacity_after_recorded_sales(): void
    {
        $event = $this->createEvent(capacity: 5, ticketsSold: 4);
        $existingReservation = $this->createReservation($event, quantity: 1);

        Livewire::test(PublicEventsPage::class)
            ->call('openTicketReservation', $event->id)
            ->set('reservationName', 'Kojo Mensah')
            ->set('reservationEmail', 'kojo@example.com')
            ->set('reservationQuantity', 1)
            ->call('reserveTickets')
            ->assertHasErrors(['reservationQuantity']);

        $this->assertDatabaseCount('ticket_reservations', 1);
        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $existingReservation->id,
            'status' => 'reserved',
        ]);
    }

    public function test_admin_can_cancel_a_reservation_and_return_tickets_to_availability(): void
    {
        $event = $this->createEvent(capacity: 2);
        $reservation = $this->createReservation($event, quantity: 2);
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Livewire::test(AdminEventsPage::class)
            ->call('openTicketReservations', $event->id)
            ->assertSee($reservation->reservation_ref)
            ->call('cancelTicketReservation', $reservation->id)
            ->assertSee('Reservation cancelled and tickets returned to availability.')
            ->assertDontSee($reservation->reservation_ref);

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'status' => 'cancelled',
        ]);

        Livewire::test(PublicEventsPage::class)
            ->assertSee('Get tickets');
    }

    public function test_admin_cannot_cancel_a_paid_reservation_without_a_refund(): void
    {
        $event = $this->createEvent(capacity: 2);
        $reservation = $this->createPaidReservation($event);
        $reservation->update(['payment_status' => 'paid']);
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Livewire::test(AdminEventsPage::class)
            ->call('openTicketReservations', $event->id)
            ->call('cancelTicketReservation', $reservation->id)
            ->assertSee('Paid reservations cannot be cancelled until a refund has been processed.');

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'payment_status' => 'paid',
            'status' => 'reserved',
        ]);
    }

    public function test_gate_check_in_accepts_a_valid_signed_qr_only_once(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $reservation->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);
        $staff = User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]);
        $this->actingAs($staff);
        $ticketUrl = URL::signedRoute('tickets.purchase', ['reference' => $reservation->payment_reference]);

        $this->postJson(route('admin.tickets.verify.scan'), ['ticket_code' => $ticketUrl])
            ->assertOk()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('reservation_ref', $reservation->reservation_ref)
            ->assertJsonPath('event', $event->title);

        $checkedInAt = $reservation->fresh()->checked_in_at;
        $this->assertNotNull($checkedInAt);
        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'checked_in_by' => $staff->id,
        ]);

        $this->postJson(route('admin.tickets.verify.scan'), ['ticket_code' => $ticketUrl])
            ->assertOk()
            ->assertJsonPath('status', 'already_checked_in');

        $this->assertTrue($checkedInAt->equalTo($reservation->fresh()->checked_in_at));
        $this->get($ticketUrl)->assertOk()->assertSee('Already checked in');
    }

    public function test_gate_check_in_rejects_unsigned_qrs_and_unpaid_reservations(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $staff = User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]);
        $this->actingAs($staff);

        $this->postJson(route('admin.tickets.verify.scan'), [
            'ticket_code' => route('tickets.purchase', ['reference' => $reservation->payment_reference]),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'invalid');

        $this->postJson(route('admin.tickets.verify.scan'), ['ticket_code' => $reservation->reservation_ref])
            ->assertUnprocessable()
            ->assertJsonPath('status', 'invalid');

        $this->assertDatabaseHas('ticket_reservations', [
            'id' => $reservation->id,
            'checked_in_at' => null,
            'checked_in_by' => null,
        ]);
    }

    public function test_ticket_sales_tracking_reports_confirmed_revenue_and_check_ins(): void
    {
        $event = $this->createEvent(capacity: 10);
        $reservation = $this->createPaidReservation($event);
        $staff = User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]);
        $reservation->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'checked_in_at' => now(),
            'checked_in_by' => $staff->id,
        ]);
        $pending = $this->createReservation($event, quantity: 1);
        $pending->update([
            'payment_reference' => 'TKT-'.Str::uuid(),
            'payment_amount' => 25,
            'payment_currency' => 'GHS',
            'payment_status' => 'pending',
        ]);

        $this->actingAs($staff);

        Livewire::test(TicketTrackingPage::class)
            ->assertSee($event->title)
            ->assertSee('75.00')
            ->assertSeeHtml('<div class="stat-value">3</div><div class="stat-label">Tickets sold</div>')
            ->assertSeeHtml('<div class="stat-value">3</div><div class="stat-label">Tickets checked in</div>')
            ->assertSeeHtml('<div class="stat-value">1</div><div class="stat-label">Payments pending</div>');
    }

    private function createEvent(int $capacity, int $ticketsSold = 0, ?float $ticketPrice = 25): Event
    {
        $this->facilityCount++;
        $facility = Facility::create([
            'name' => 'Ticket Test Facility '.$this->facilityCount,
            'slug' => 'ticket-test-facility-'.$this->facilityCount,
            'type' => 'pitch',
            'description' => 'Facility for ticket reservation tests.',
            'capacity' => $capacity,
            'hourly_rate' => 100,
            'status' => 'operational',
        ]);

        return Event::create([
            'title' => 'Ticket Test Event',
            'type' => 'community',
            'facility_id' => $facility->id,
            'date' => today()->addDays(3)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'capacity' => $capacity,
            'tickets_sold' => $ticketsSold,
            'ticket_price' => $ticketPrice,
            'status' => 'confirmed',
            'ticket_status' => 'open',
        ]);
    }

    private function createReservation(Event $event, int $quantity): TicketReservation
    {
        return TicketReservation::create([
            'event_id' => $event->id,
            'reservation_ref' => TicketReservation::generateReference(),
            'contact_name' => 'Existing Ticket Holder',
            'contact_email' => 'existing@example.com',
            'quantity' => $quantity,
            'status' => 'reserved',
        ]);
    }

    private function createPaidReservation(Event $event): TicketReservation
    {
        $reservation = $this->createReservation($event, quantity: 3);

        $reservation->update([
            'payment_reference' => 'TKT-'.Str::uuid(),
            'payment_amount' => 75,
            'payment_currency' => 'GHS',
            'payment_status' => 'pending',
        ]);

        return $reservation->fresh();
    }
}
