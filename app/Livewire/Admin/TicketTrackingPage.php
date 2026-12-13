<?php

namespace App\Livewire\Admin;

use App\Models\Event;
use App\Models\TicketReservation;

class TicketTrackingPage extends AdminPage
{
    public function render()
    {
        $paidReservations = TicketReservation::query()
            ->where('status', 'reserved')
            ->where('payment_status', 'paid');

        return view('livewire.admin.ticket-tracking-page', [
            'metrics' => [
                'revenue' => (clone $paidReservations)->sum('payment_amount'),
                'tickets' => (clone $paidReservations)->sum('quantity'),
                'reservations' => (clone $paidReservations)->count(),
                'checkedIn' => (clone $paidReservations)->whereNotNull('checked_in_at')->sum('quantity'),
                'pending' => TicketReservation::query()
                    ->where('status', 'reserved')
                    ->where('payment_status', 'pending')
                    ->count(),
            ],
            'events' => Event::query()
                ->with('facility')
                ->withCount(['ticketReservations as paid_reservations' => fn ($query) => $query
                    ->where('status', 'reserved')
                    ->where('payment_status', 'paid')])
                ->withSum(['ticketReservations as paid_tickets' => fn ($query) => $query
                    ->where('status', 'reserved')
                    ->where('payment_status', 'paid')], 'quantity')
                ->withSum(['ticketReservations as paid_revenue' => fn ($query) => $query
                    ->where('status', 'reserved')
                    ->where('payment_status', 'paid')], 'payment_amount')
                ->orderByDesc('date')
                ->paginate(10),
            'recentReservations' => TicketReservation::query()
                ->with('event')
                ->where('payment_status', 'paid')
                ->latest('paid_at')
                ->limit(10)
                ->get(),
        ])->layout('layouts.app', ['title' => 'Track Ticket Sales']);
    }
}
