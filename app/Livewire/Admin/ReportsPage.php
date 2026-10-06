<?php

namespace App\Livewire\Admin;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use Livewire\Attributes\Url;
use Livewire\Component;

class ReportsPage extends Component
{
    #[Url]
    public string $period = '6m';

    public function updatedPeriod()
    {
        if (! in_array($this->period, ['6m', 'year', 'last_year'], true)) {
            $this->period = '6m';
        }

        // Charts live inside wire:ignore; ask the page to redraw them.
        $this->dispatch('reports-updated');
    }

    public function render()
    {
        $months = match ($this->period) {
            'year' => collect(range(0, now()->month - 1))->map(fn ($i) => now()->startOfYear()->addMonths($i)),
            'last_year' => collect(range(0, 11))->map(fn ($i) => now()->subYear()->startOfYear()->addMonths($i)),
            default => collect(range(5, 0))->map(fn ($i) => now()->subMonthsNoOverflow($i)->startOfMonth()),
        };
        $monthLabels = $months->map(fn ($m) => $m->format('M'))->values();
        $rangeStart = $months->first()->copy()->startOfMonth();
        $rangeEnd = $months->last()->copy()->endOfMonth();

        $bookingsInRange = fn () => Booking::whereBetween('date', [$rangeStart, $rangeEnd])->where('status', '!=', 'cancelled');
        $eventsInRange = fn () => Event::whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);

        $facilities = Facility::orderBy('id')->get();
        $revenueByFacility = $facilities->map(function ($facility) use ($months) {
            return $months->map(function ($month) use ($facility) {
                return (float) Booking::where('facility_id', $facility->id)
                    ->whereBetween('date', [$month, $month->copy()->endOfMonth()])
                    ->where('status', '!=', 'cancelled')
                    ->sum('amount');
            })->values();
        });

        $purposeSplit = $bookingsInRange()->selectRaw('purpose, count(*) as total')->groupBy('purpose')->pluck('total', 'purpose');

        $attendanceTrend = $months->map(function ($month) {
            return (int) Event::whereBetween('date', [$month, $month->copy()->endOfMonth()])->sum('tickets_sold');
        });

        $topEvents = $eventsInRange()->get()
            ->map(fn ($event) => $event->setAttribute('estimated_revenue', $event->tickets_sold * (float) $event->ticket_price))
            ->sortByDesc('estimated_revenue')
            ->take(5);

        $totalRevenue = (float) $bookingsInRange()->sum('amount');
        $totalBookings = $bookingsInRange()->count();

        return view('livewire.admin.reports-page', [
            'monthLabels' => $monthLabels,
            'revenueByFacility' => $revenueByFacility,
            'facilities' => $facilities,
            'purposeSplit' => $purposeSplit,
            'attendanceTrend' => $attendanceTrend,
            'topEvents' => $topEvents,
            'totalRevenue' => $totalRevenue,
            'totalAttendance' => (int) $eventsInRange()->sum('tickets_sold'),
            'eventsHosted' => $eventsInRange()->count(),
            'avgBookingValue' => $totalBookings > 0 ? $totalRevenue / $totalBookings : 0,
        ])->layout('layouts.app', [
            'title' => 'Reports & Analytics',
            'searchPlaceholder' => 'Search reports…',
        ]);
    }
}
