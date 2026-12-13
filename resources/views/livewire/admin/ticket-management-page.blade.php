<div>
    <div class="page-header mb-4">
        <div class="crumb mb-1">Admin / Ticketing</div>
        <h3 class="fw-bold mb-1">Manage Tickets</h3>
        <p class="text-secondary mb-0 small">Review reservations, payment status, and gate check-ins.</p>
    </div>

    @if ($notice)
        <div class="alert alert-info" role="status">{{ $notice }}</div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ number_format($counts['reserved']) }}</div><div class="stat-label">Active reservations</div></div>
                <div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ number_format($counts['cancelled']) }}</div><div class="stat-label">Cancelled reservations</div></div>
                <div class="stat-icon" style="background:#FBE7E7;color:var(--danger);"><i class="bi bi-ticket-perforated"></i></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Reservations</h5>
                <p class="text-secondary small mb-0">Search by reference, attendee, email, or event.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <input class="form-control form-control-sm" style="min-width:220px" wire:model.live.debounce.400ms="search" placeholder="Search tickets...">
                <select class="form-select form-select-sm" wire:model.live="status" aria-label="Filter by reservation status">
                    <option value="reserved">Active</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="all">All statuses</option>
                </select>
                <select class="form-select form-select-sm" wire:model.live="paymentStatus" aria-label="Filter by payment status">
                    <option value="all">All payments</option>
                    <option value="paid">Paid</option>
                    <option value="pending">Pending</option>
                    <option value="failed">Failed</option>
                    <option value="not_required">Free</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Reservation</th>
                        <th>Attendee</th>
                        <th>Event</th>
                        <th>Qty</th>
                        <th>Payment</th>
                        <th>Gate status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservations as $reservation)
                        <tr wire:key="ticket-management-{{ $reservation->id }}">
                            <td>
                                <div class="font-mono small">{{ $reservation->reservation_ref }}</div>
                                <div class="text-secondary small">{{ $reservation->created_at->format('M d, Y') }}</div>
                            </td>
                            <td>
                                <div>{{ $reservation->contact_name }}</div>
                                <a class="small" href="mailto:{{ $reservation->contact_email }}">{{ $reservation->contact_email }}</a>
                            </td>
                            <td>{{ $reservation->event?->title ?? 'Event removed' }}</td>
                            <td>{{ number_format($reservation->quantity) }}</td>
                            <td>
                                <span class="badge {{ $reservation->payment_status === 'paid' ? 'bg-success' : ($reservation->payment_status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ match ($reservation->payment_status) { 'paid' => 'Paid', 'pending' => 'Pending', 'failed' => 'Failed', default => 'Free' } }}
                                </span>
                            </td>
                            <td>
                                @if ($reservation->checked_in_at)
                                    <span class="badge bg-success">Checked in</span>
                                    <div class="text-secondary small">{{ $reservation->checked_in_at->format('M d, g:i A') }}</div>
                                @elseif ($reservation->status === 'cancelled')
                                    <span class="badge bg-secondary">Cancelled</span>
                                @elseif ($reservation->payment_status === 'paid')
                                    <span class="badge bg-light text-dark">Not checked in</span>
                                @else
                                    <span class="badge bg-light text-dark">Not eligible</span>
                                @endif
                            </td>
                            <td class="text-end">
                                @if ($reservation->status === 'reserved' && $reservation->payment_status !== 'paid')
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3"
                                        wire:click="cancelReservation({{ $reservation->id }})"
                                        wire:confirm="Cancel this reservation and return its tickets to availability?">
                                        Cancel
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">No reservations match those filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $reservations->links() }}</div>
    </div>
</div>
