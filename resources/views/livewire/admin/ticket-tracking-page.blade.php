<div>
    <div class="page-header mb-4">
        <div class="crumb mb-1">Admin / Ticketing</div>
        <h3 class="fw-bold mb-1">Track Ticket Sales</h3>
        <p class="text-secondary mb-0 small">Monitor confirmed sales, revenue, payment status, and gate attendance.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">GH&#8373;{{ number_format((float) $metrics['revenue'], 2) }}</div><div class="stat-label">Confirmed revenue</div></div>
                <div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ number_format($metrics['tickets']) }}</div><div class="stat-label">Tickets sold</div></div>
                <div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ number_format($metrics['checkedIn']) }}</div><div class="stat-label">Tickets checked in</div></div>
                <div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-person-check"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ number_format($metrics['pending']) }}</div><div class="stat-label">Payments pending</div></div>
                <div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>

    <div class="panel mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="fw-bold mb-1">Event performance</h5>
                <p class="text-secondary small mb-0">Paid reservation totals by event.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead><tr><th>Event</th><th>Date</th><th>Facility</th><th>Reservations</th><th>Tickets sold</th><th>Revenue</th></tr></thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr wire:key="ticket-tracking-event-{{ $event->id }}">
                            <td class="fw-semibold">{{ $event->title }}</td>
                            <td>{{ $event->date->format('M d, Y') }}</td>
                            <td>{{ $event->facility?->name ?? '—' }}</td>
                            <td>{{ number_format($event->paid_reservations) }}</td>
                            <td>{{ number_format($event->paid_tickets ?? 0) }}</td>
                            <td>GH&#8373;{{ number_format((float) ($event->paid_revenue ?? 0), 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No events have been created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $events->links() }}</div>
    </div>

    <div class="panel">
        <h5 class="fw-bold mb-3">Recent paid reservations</h5>
        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0">
                <thead><tr><th>Reference</th><th>Attendee</th><th>Event</th><th>Tickets</th><th>Amount</th><th>Paid</th></tr></thead>
                <tbody>
                    @forelse ($recentReservations as $reservation)
                        <tr wire:key="ticket-tracking-reservation-{{ $reservation->id }}">
                            <td class="font-mono small">{{ $reservation->reservation_ref }}</td>
                            <td>{{ $reservation->contact_name }}</td>
                            <td>{{ $reservation->event?->title ?? 'Event removed' }}</td>
                            <td>{{ number_format($reservation->quantity) }}</td>
                            <td>GH&#8373;{{ number_format((float) $reservation->payment_amount, 2) }}</td>
                            <td>{{ $reservation->paid_at?->format('M d, Y g:i A') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No paid reservations yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
