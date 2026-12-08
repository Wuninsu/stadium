<?php

namespace Tests\Feature;

use App\Livewire\Admin\BookingsPage;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\StadiumSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StadiumSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_bookings_cover_dashboard_months_filters_and_pagination(): void
    {
        $this->seed(StadiumSeeder::class);

        $bookings = Booking::query()->get();
        $this->assertCount(21, $bookings);

        $chartMonths = collect(range(5, 0))
            ->map(fn (int $monthsAgo) => now()->subMonthsNoOverflow($monthsAgo)->format('Y-m'))
            ->all();

        $bookedMonths = $bookings
            ->map(fn (Booking $booking) => $booking->date->format('Y-m'))
            ->intersect($chartMonths)
            ->unique();

        $this->assertCount(6, $bookedMonths);

        $statusCounts = $bookings->countBy('status');
        $this->assertSame(11, $statusCounts->get('confirmed'));
        $this->assertSame(6, $statusCounts->get('pending'));
        $this->assertSame(4, $statusCounts->get('cancelled'));

        $this->actingAs(User::query()->where('email', 'alhassan@aliumahamastadium.gh')->firstOrFail());

        Livewire::test(BookingsPage::class)
            ->assertSee('Showing 10 of 21 bookings')
            ->call('nextPage')
            ->assertSee('BK-2207')
            ->call('nextPage')
            ->assertSee('Showing 1 of 21 bookings')
            ->assertSee('BK-2206');

        Livewire::test(BookingsPage::class)
            ->call('setStatus', 'Pending')
            ->assertSee('Pending (6)')
            ->assertSee('Showing 6 of 21 bookings')
            ->assertSee('BK-2207')
            ->assertDontSee('BK-2206');
    }
}
