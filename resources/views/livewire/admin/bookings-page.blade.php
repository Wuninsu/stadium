<div>
    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Bookings</div>
            <h3 class="fw-bold mb-0">Bookings</h3>
            <p class="text-secondary mb-0 small">Review, approve and manage all facility reservation requests.</p>
        </div>
        <button type="button" class="btn btn-flood rounded-3" wire:click="openCreateModal"><i class="bi bi-plus-lg me-1"></i>New Booking</button>
    </div>

    @if ($successMessage)
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ $successMessage }}
            <button type="button" class="btn-close" aria-label="Dismiss" wire:click="$set('successMessage', null)"></button>
        </div>
    @endif

    @error('bookingStatus')
        <div class="alert alert-warning" role="alert">{{ $message }}</div>
    @enderror

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ $counts['Pending'] }}</div><div class="stat-label">Pending review</div></div>
                <div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ $counts['Confirmed'] }}</div><div class="stat-label">Confirmed</div></div>
                <div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-check-circle"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">{{ $counts['Cancelled'] }}</div><div class="stat-label">Cancelled</div></div>
                <div class="stat-icon" style="background:#FBE7E7;color:var(--danger);"><i class="bi bi-x-circle"></i></div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card">
                <div><div class="stat-value">GH&#8373;{{ number_format($bookingAmount, 2) }}</div><div class="stat-label">Active booking amount</div></div>
                <div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-receipt"></i></div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <ul class="nav nav-pills-soft gap-1">
                @foreach (['All', 'Pending', 'Confirmed', 'Cancelled'] as $option)
                    <li class="nav-item">
                        <button type="button" wire:click="setStatus('{{ $option }}')" class="nav-link {{ $status === $option ? 'active' : '' }}">{{ $option }} ({{ $counts[$option] }})</button>
                    </li>
                @endforeach
            </ul>
            <div class="d-flex gap-2">
                <div class="input-group input-group-sm" style="max-width:220px;">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input class="form-control" wire:model.live.debounce.400ms="search" placeholder="Search booking, org...">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-modern align-middle">
                <thead>
                    <tr>
                        <th>Booking ID</th><th>Organisation</th><th>Facility</th><th>Date &amp; Time</th><th>Purpose</th><th>Amount</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td class="font-mono small">{{ $booking->booking_ref }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img class="row-avatar" src="https://ui-avatars.com/api/?name={{ urlencode($booking->organisation ?? $booking->contact_name) }}&background=0B6E4F&color=fff">
                                    {{ $booking->organisation ?? $booking->contact_name }}
                                </div>
                            </td>
                            <td>{{ $booking->facility->name }}</td>
                            <td>{{ $booking->date->format('M d') }}, {{ \Carbon\Carbon::parse($booking->start_time)->format('g:i A') }}</td>
                            <td>{{ $booking->purpose_label }}</td>
                            <td class="font-mono">GH&#8373;{{ number_format($booking->amount) }}</td>
                            <td><span class="badge {{ $booking->status_badge_class }}">{{ ucfirst($booking->status) }}</span></td>
                            <td>
                                <div class="d-flex gap-1">
                                    @if ($booking->status === 'pending')
                                        <button type="button" wire:click="approve({{ $booking->id }})" class="btn btn-sm btn-pitch" title="Approve"><i class="bi bi-check-lg"></i></button>
                                    @endif
                                    <button type="button" wire:click="view({{ $booking->id }})" class="btn btn-sm btn-outline-pitch" title="View"><i class="bi bi-eye"></i></button>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            @if ($booking->status !== 'cancelled')
                                                <li><button type="button" class="dropdown-item text-danger" wire:click="cancel({{ $booking->id }})">Cancel booking</button></li>
                                            @endif
                                            @if ($booking->status !== 'confirmed')
                                                <li><button type="button" class="dropdown-item" wire:click="approve({{ $booking->id }})">Mark confirmed</button></li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-secondary py-4">No bookings match that filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <span class="small text-secondary">Showing {{ $bookings->count() }} of {{ $counts['All'] }} bookings</span>
            {{ $bookings->links() }}
        </div>
    </div>

    <div class="modal fade" id="createBookingModal" tabindex="-1" aria-labelledby="createBookingModalTitle" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content rounded-4" wire:submit="createBooking">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title fw-bold" id="createBookingModalTitle">Create a booking</h5>
                            <p class="small text-secondary mb-0">Add a pending facility reservation without leaving this page.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="adminBookingFacility" class="form-label small fw-semibold">Facility</label>
                                <select id="adminBookingFacility" class="form-select @error('facility_id') is-invalid @enderror" wire:model="facility_id">
                                    <option value="">Select a facility...</option>
                                    @foreach ($facilities as $facility)
                                        <option value="{{ $facility->id }}" @disabled($facility->status === 'maintenance')>
                                            {{ $facility->name }}{{ $facility->status === 'maintenance' ? ' - Under maintenance' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('facility_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingDate" class="form-label small fw-semibold">Date</label>
                                <input id="adminBookingDate" type="date" class="form-control @error('date') is-invalid @enderror" wire:model="date">
                                @error('date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label for="adminBookingStartTime" class="form-label small fw-semibold">Start time</label>
                                <input id="adminBookingStartTime" type="time" class="form-control @error('start_time') is-invalid @enderror" wire:model="start_time">
                                @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-3">
                                <label for="adminBookingEndTime" class="form-label small fw-semibold">End time</label>
                                <input id="adminBookingEndTime" type="time" class="form-control @error('end_time') is-invalid @enderror" wire:model="end_time">
                                @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingPurpose" class="form-label small fw-semibold">Purpose</label>
                                <select id="adminBookingPurpose" class="form-select @error('purpose') is-invalid @enderror" wire:model="purpose">
                                    <option value="league_fixture">League fixture</option>
                                    <option value="training">Team training</option>
                                    <option value="community_event">School / community event</option>
                                    <option value="private_function">Private function</option>
                                </select>
                                @error('purpose') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingAttendance" class="form-label small fw-semibold">Expected attendance</label>
                                <input id="adminBookingAttendance" type="number" min="1" class="form-control @error('expected_attendance') is-invalid @enderror" wire:model="expected_attendance">
                                @error('expected_attendance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingContactName" class="form-label small fw-semibold">Contact name</label>
                                <input id="adminBookingContactName" type="text" class="form-control @error('contact_name') is-invalid @enderror" wire:model="contact_name">
                                @error('contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingOrganisation" class="form-label small fw-semibold">Organisation <span class="text-secondary">(optional)</span></label>
                                <input id="adminBookingOrganisation" type="text" class="form-control @error('organisation') is-invalid @enderror" wire:model="organisation">
                                @error('organisation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingContactEmail" class="form-label small fw-semibold">Contact email</label>
                                <input id="adminBookingContactEmail" type="email" class="form-control @error('contact_email') is-invalid @enderror" wire:model="contact_email">
                                @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="adminBookingContactPhone" class="form-label small fw-semibold">Phone <span class="text-secondary">(optional)</span></label>
                                <input id="adminBookingContactPhone" type="tel" class="form-control @error('contact_phone') is-invalid @enderror" wire:model="contact_phone">
                                @error('contact_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="adminBookingNotes" class="form-label small fw-semibold">Additional notes <span class="text-secondary">(optional)</span></label>
                                <textarea id="adminBookingNotes" rows="3" class="form-control @error('notes') is-invalid @enderror" wire:model="notes"></textarea>
                                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-pitch rounded-3" wire:loading.attr="disabled" wire:target="createBooking">
                            <span wire:loading.remove wire:target="createBooking">Create booking</span>
                            <span wire:loading wire:target="createBooking">Saving...</span>
                        </button>
                    </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="bookingModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Booking <span class="font-mono">{{ $viewing?->booking_ref }}</span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                @if ($viewing)
                    <div class="modal-body">
                        <div class="mb-3"><span class="badge {{ $viewing->status_badge_class }}">{{ ucfirst($viewing->status) }}</span></div>
                        <dl class="row small mb-0">
                            <dt class="col-5 text-secondary fw-semibold">Organisation</dt><dd class="col-7">{{ $viewing->organisation ?? '—' }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Facility</dt><dd class="col-7">{{ $viewing->facility?->name ?? '—' }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Date</dt><dd class="col-7">{{ $viewing->date->format('D, j M Y') }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Time</dt><dd class="col-7">{{ \Carbon\Carbon::parse($viewing->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($viewing->end_time)->format('g:i A') }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Purpose</dt><dd class="col-7">{{ $viewing->purpose_label }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Expected attendance</dt><dd class="col-7">{{ $viewing->expected_attendance ? number_format($viewing->expected_attendance) : '—' }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Amount</dt><dd class="col-7 font-mono">GH&#8373;{{ number_format($viewing->amount, 2) }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Contact</dt><dd class="col-7">{{ $viewing->contact_name }}</dd>
                            <dt class="col-5 text-secondary fw-semibold">Email</dt><dd class="col-7"><a href="mailto:{{ $viewing->contact_email }}">{{ $viewing->contact_email }}</a></dd>
                            <dt class="col-5 text-secondary fw-semibold">Phone</dt><dd class="col-7">{{ $viewing->contact_phone ?? '—' }}</dd>
                            @if ($viewing->notes)
                                <dt class="col-5 text-secondary fw-semibold">Notes</dt><dd class="col-7">{{ $viewing->notes }}</dd>
                            @endif
                        </dl>
                    </div>
                    <div class="modal-footer border-0">
                        @if ($viewing->status !== 'cancelled')
                            <button type="button" class="btn btn-outline-secondary rounded-3" wire:click="cancel({{ $viewing->id }})" wire:confirm="Cancel this booking?">Cancel booking</button>
                        @endif
                        @if ($viewing->status !== 'confirmed')
                            <button type="button" class="btn btn-pitch rounded-3" wire:click="approve({{ $viewing->id }})">Confirm</button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
