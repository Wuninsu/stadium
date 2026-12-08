<?php

namespace App\Livewire\Admin;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Facility;
use Livewire\Attributes\Url;

class ReportsPage extends AdminPage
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

        $bookingsInRange = fn () => Booking::whereBetween('date', [$rangeStart, $rangeEnd])
            ->whereIn('status', ['pending', 'confirmed']);
        $eventsInRange = fn () => Event::whereBetween('date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);

        $facilities = Facility::orderBy('id')->get();
        $bookingAmountsByFacility = $facilities->map(function ($facility) use ($months) {
            return $months->map(function ($month) use ($facility) {
                return (float) Booking::where('facility_id', $facility->id)
                    ->whereBetween('date', [$month, $month->copy()->endOfMonth()])
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->sum('amount');
            })->values();
        });

        $purposeSplit = $bookingsInRange()->selectRaw('purpose, count(*) as total')->groupBy('purpose')->pluck('total', 'purpose');

        $ticketSalesTrend = $months->map(function ($month) {
            return (int) Event::whereBetween('date', [$month, $month->copy()->endOfMonth()])->sum('tickets_sold');
        });

        $topEvents = $eventsInRange()->get()
            ->map(fn ($event) => $event->setAttribute(
                'estimated_ticket_value',
                $event->ticket_price === null ? null : $event->tickets_sold * (float) $event->ticket_price,
            ))
            ->sortByDesc('estimated_ticket_value')
            ->take(5);

        $totalBookingAmount = (float) $bookingsInRange()->sum('amount');
        $bookingCount = $bookingsInRange()->count();

        return view('livewire.admin.reports-page', [
            'monthLabels' => $monthLabels,
            'bookingAmountsByFacility' => $bookingAmountsByFacility,
            'facilities' => $facilities,
            'purposeSplit' => $purposeSplit,
            'ticketSalesTrend' => $ticketSalesTrend,
            'topEvents' => $topEvents,
            'totalBookingAmount' => $totalBookingAmount,
            'recordedTicketsSold' => (int) $eventsInRange()->sum('tickets_sold'),
            'eventsScheduled' => $eventsInRange()->count(),
            'averageBookingAmount' => $bookingCount > 0 ? $totalBookingAmount / $bookingCount : 0,
        ])->layout('layouts.app', [
            'title' => 'Reports & Analytics',
            'searchPlaceholder' => 'Search reports…',
        ]);
    }
}
