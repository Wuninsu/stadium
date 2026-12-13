<?php

namespace Tests\Feature;

use App\Livewire\Admin\DashboardPage;
use App\Livewire\Auth\LoginPage;
use App\Livewire\Public\EventsPage;
use App\Livewire\Public\HomePage;
use App\Models\Event;
use App\Models\Facility;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectUiPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_auth_pages_render(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeHtml('data-bs-toggle="offcanvas"')
            ->assertSeeHtml('aria-controls="navMain"')
            ->assertSeeHtml('class="offcanvas-lg offcanvas-end public-nav-menu"')
            ->assertSeeHtml('aria-labelledby="navMainTitle"')
            ->assertSeeHtml('data-bs-dismiss="offcanvas" data-bs-target="#navMain"');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/test-token')->assertOk();
        $this->get('/verify-otp')->assertOk();
        $this->get('/events')->assertOk();
        $this->get('/booking')->assertOk();
        $this->get('/contact')->assertOk();
    }

    public function test_home_page_explains_when_no_upcoming_events_are_scheduled(): void
    {
        Livewire::test(HomePage::class)
            ->assertSee('No upcoming fixtures or events are currently scheduled.')
            ->assertSeeHtml('data-home-hero-slider')
            ->assertSeeHtml(asset('images/stadium/stadium-pitch.jpg'))
            ->assertSeeHtml('CC BY-SA 4.0');
    }

    public function test_login_form_labels_and_password_toggle_are_accessible(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSeeHtml('for="loginEmail"')
            ->assertSeeHtml('id="loginEmail"')
            ->assertSeeHtml('autocomplete="username"')
            ->assertSeeHtml('for="loginPassword"')
            ->assertSeeHtml('autocomplete="current-password"')
            ->assertSeeHtml('type="button" class="input-group-text bg-white" data-toggle-password="#loginPassword" aria-controls="loginPassword" aria-label="Show password" aria-pressed="false"')
            ->assertDontSee('Sign in with SSO');

        Livewire::test(LoginPage::class)
            ->call('login')
            ->assertHasErrors(['email', 'password'])
            ->assertSeeHtml('id="loginEmailError"')
            ->assertSeeHtml('id="loginPasswordError"');
    }

    public function test_authenticated_users_visiting_login_are_redirected_to_their_landing_page(): void
    {
        $users = [
            [['role' => 'admin', 'access_level' => 'full'], 'admin'],
            [['role' => 'ticketing_lead', 'access_level' => 'bookings_only'], 'admin.bookings'],
            [['role' => 'facilities_manager', 'access_level' => 'facilities_only'], 'admin.facilities'],
            [['role' => 'customer', 'access_level' => null], 'home'],
        ];

        foreach ($users as [$attributes, $landingRoute]) {
            $this->actingAs(User::factory()->create($attributes))
                ->get('/login')
                ->assertRedirect(route($landingRoute));
        }
    }

    public function test_admin_pages_redirect_guests_to_login(): void
    {
        foreach ($this->adminPaths() as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_admin_pages_render_for_authenticated_users(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        foreach ($this->adminPaths() as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_gate_ticket_verification_uses_a_standalone_layout(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]));

        $this->get('/admin/tickets/verify')
            ->assertOk()
            ->assertSee('Ticket verification')
            ->assertSee('Back to dashboard')
            ->assertSee(route('admin.bookings'))
            ->assertSeeHtml('<body class="gate-verification-page">')
            ->assertDontSeeHtml('<aside class="sidebar"')
            ->assertDontSeeHtml('<header class="topbar"');
    }

    public function test_limited_access_users_can_only_open_their_assigned_admin_page(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]));

        $this->get('/admin/bookings')
            ->assertOk()
            ->assertSee(route('admin.bookings'))
            ->assertSee(route('admin.tickets.manage'))
            ->assertSee(route('admin.tickets.verify'))
            ->assertDontSee(route('admin.tickets.track'))
            ->assertDontSee(route('admin.facilities'))
            ->assertDontSee(route('admin.reports'));
        foreach (['/admin/tickets', '/admin/tickets/verify'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach ($this->adminPaths() as $path) {
            if (! in_array($path, ['/admin/bookings', '/admin/tickets', '/admin/tickets/verify'], true)) {
                $this->get($path)->assertForbidden();
            }
        }

        $this->actingAs(User::factory()->create([
            'role' => 'facilities_manager',
            'access_level' => 'facilities_only',
        ]));

        $this->get('/admin/facilities')
            ->assertOk()
            ->assertSee(route('admin.facilities'))
            ->assertDontSee(route('admin.bookings'))
            ->assertDontSee(route('admin.settings'));
        foreach ($this->adminPaths() as $path) {
            if ($path !== '/admin/facilities') {
                $this->get($path)->assertForbidden();
            }
        }
    }

    public function test_customers_and_users_without_access_level_cannot_open_admin_pages(): void
    {
        foreach ([
            ['role' => 'customer', 'access_level' => null],
            ['role' => 'facilities_manager', 'access_level' => null],
            ['role' => 'customer', 'access_level' => 'full'],
        ] as $attributes) {
            $this->actingAs(User::factory()->create($attributes));

            foreach ($this->adminPaths() as $path) {
                $this->get($path)->assertForbidden();
            }
        }
    }

    public function test_default_routes_match_each_users_access_level(): void
    {
        $customer = User::factory()->make([
            'role' => 'customer',
            'access_level' => null,
        ]);

        $bookingManager = User::factory()->make([
            'role' => 'ticketing_lead',
            'access_level' => 'bookings_only',
        ]);

        $facilityManager = User::factory()->make([
            'role' => 'facilities_manager',
            'access_level' => 'facilities_only',
        ]);

        $this->assertSame('home', AdminAccess::landingRoute($customer));
        $this->assertSame('admin.bookings', AdminAccess::landingRoute($bookingManager));
        $this->assertSame('admin.facilities', AdminAccess::landingRoute($facilityManager));
    }

    public function test_livewire_requests_recheck_access_after_a_users_access_changes(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]);

        $this->actingAs($user);
        $component = Livewire::test(DashboardPage::class);

        $user->update(['access_level' => 'facilities_only']);

        $component->call('exportReport')->assertForbidden();
    }

    public function test_unavailable_controls_are_disabled_and_ticket_reservations_are_available(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $this->get('/admin')
            ->assertOk()
            ->assertSeeHtml('aria-label="Admin search unavailable"')
            ->assertSeeHtml('aria-label="Notifications unavailable"')
            ->assertSeeHtml('aria-label="Messages unavailable"');

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSeeHtml('Profile photo management is not available yet.');

        $facility = Facility::create([
            'name' => 'Ticket Test Facility',
            'slug' => 'ticket-test-facility',
            'type' => 'pitch',
            'description' => 'Facility for ticket-control tests.',
            'capacity' => 1000,
            'hourly_rate' => 100,
            'status' => 'operational',
        ]);

        $openTicketEventId = null;
        foreach (['open', 'sold_out'] as $ticketStatus) {
            $event = Event::create([
                'title' => 'Ticket Test '.$ticketStatus,
                'type' => 'community',
                'facility_id' => $facility->id,
                'date' => now()->addDay()->toDateString(),
                'start_time' => '15:00',
                'end_time' => '17:00',
                'capacity' => 1000,
                'tickets_sold' => 0,
                'ticket_price' => 0,
                'status' => 'confirmed',
                'ticket_status' => $ticketStatus,
            ]);

            if ($ticketStatus === 'open') {
                $openTicketEventId = $event->id;
            }
        }

        $this->get('/events')
            ->assertOk()
            ->assertSeeHtml('wire:click="openTicketReservation('.$openTicketEventId.')"')
            ->assertDontSeeHtml('title="Online ticket sales are not available yet"')
            ->assertSeeHtml('<button type="button" class="btn btn-sm btn-outline-pitch rounded-3" disabled title="Waitlists are not available yet">Waitlist</button>');

        Livewire::test(EventsPage::class)
            ->call('openTicketReservation', $openTicketEventId)
            ->assertSee('Reserve tickets')
            ->assertSee('No payment is required for these tickets.');
    }

    public function test_dashboard_and_public_metrics_use_available_data_or_clear_unavailable_labels(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $this->get('/admin')
            ->assertOk()
            ->assertSee('No Main Pitch data');

        Livewire::test(HomePage::class)
            ->assertSee('N/A')
            ->assertSee('Pitch status unavailable')
            ->assertSee('Events & fixtures this year');

        $mainPitch = $this->createMetricFacility('main-pitch', 'Main Pitch', 12345, 'operational', 63);
        $this->createMetricFacility('training-pitch', 'Training Pitch', 18000, 'maintenance', 20);
        $eventDate = now()->startOfYear()->addDays(5)->toDateString();
        $this->createMetricEvent($mainPitch, 'Metric Test Event One', $eventDate);
        $this->createMetricEvent($mainPitch, 'Metric Test Event Two', $eventDate);

        $this->get('/admin')
            ->assertOk()
            ->assertSeeHtml('data-count="63"');

        Livewire::test(HomePage::class)
            ->assertSee('12,345')
            ->assertSee('1/2')
            ->assertSeeHtml('data-count="2"');

        $this->get('/contact')
            ->assertOk()
            ->assertSee('12,345')
            ->assertSee('Events scheduled this year')
            ->assertSee('2');

        $this->get('/admin/staff')
            ->assertOk()
            ->assertSee('Vacancy tracking is unavailable.')
            ->assertSee('N/A');
    }

    public function test_facility_cards_flag_past_maintenance_dates_as_overdue(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $pastDate = today()->subDay();
        $overdueFacility = $this->createMetricFacility('overdue-maintenance', 'Overdue Maintenance Facility', 100, 'operational', 0);
        $overdueFacility->update(['next_maintenance_at' => $pastDate->toDateString()]);

        $servicingFacility = $this->createMetricFacility('overdue-servicing', 'Overdue Servicing Facility', 100, 'maintenance', 0);
        $servicingFacility->update(['next_maintenance_at' => $pastDate->toDateString()]);

        $this->get('/admin/facilities')
            ->assertOk()
            ->assertSee('Maintenance overdue')
            ->assertSee('Overdue since '.$pastDate->format('M d'));
    }

    private function createMetricFacility(
        string $slug,
        string $name,
        int $capacity,
        string $status,
        int $utilisationPercent,
    ): Facility {
        return Facility::create([
            'name' => $name,
            'slug' => $slug,
            'type' => 'pitch',
            'description' => 'Facility used to test operational metrics.',
            'capacity' => $capacity,
            'hourly_rate' => 100,
            'status' => $status,
            'utilisation_percent' => $utilisationPercent,
        ]);
    }

    private function createMetricEvent(Facility $facility, string $title, string $date): Event
    {
        return Event::create([
            'title' => $title,
            'type' => 'community',
            'facility_id' => $facility->id,
            'date' => $date,
            'start_time' => '15:00',
            'end_time' => '17:00',
            'capacity' => $facility->capacity,
            'status' => 'confirmed',
            'ticket_status' => 'open',
        ]);
    }

    private function adminPaths(): array
    {
        return [
            '/admin',
            '/admin/bookings',
            '/admin/tickets',
            '/admin/tickets/track',
            '/admin/tickets/verify',
            '/admin/facilities',
            '/admin/events',
            '/admin/reports',
            '/admin/settings',
            '/admin/staff',
            '/admin/teams',
        ];
    }
}
