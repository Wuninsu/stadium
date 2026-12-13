<div>
    @php
        $typeShortLabel = fn ($type) => match ($type) {
            'league_fixture' => 'Match',
            'athletics' => 'Athletics',
            'tournament' => 'Final',
            'youth' => 'Relay',
            default => 'Event',
        };
        $dayBadgeClass = fn ($event) => $event->type === 'tournament' ? 'badge-soft-red' : ($event->status === 'confirmed' ? 'badge-soft-green' : 'badge-soft-yellow');
    @endphp

    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Events &amp; Fixtures</div>
            <h3 class="fw-bold mb-0">Events &amp; Fixtures</h3>
            <p class="text-secondary mb-0 small">Schedule matches, tournaments and public events across all facilities.</p>
        </div>
        <button type="button" class="btn btn-flood rounded-3" wire:click="openScheduleModal"><i class="bi bi-plus-lg me-1"></i>Schedule Event</button>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="panel-title mb-0">{{ $monthLabel }}</h6>
                    <div class="btn-group">
                        <button type="button" wire:click="prevMonth" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" wire:click="nextMonth" class="btn btn-sm btn-outline-secondary"><i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-modern text-center">
                        <thead><tr><th>Sun</th><th>Mon</th><th>Tue</th><th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th></tr></thead>
                        <tbody>
                            @foreach ($weeks as $week)
                                <tr>
                                    @foreach ($week as $day)
                                        <td class="{{ $day['inMonth'] ? '' : 'text-secondary' }}">
                                            <div class="fw-semibold">{{ $day['date']->day }}</div>
                                            @foreach ($day['events'] as $event)
                                                <span class="badge {{ $dayBadgeClass($event) }}" style="font-size:.62rem;">{{ $typeShortLabel($event->type) }}</span>
                                            @endforeach
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <h6 class="panel-title mb-3">All scheduled events</h6>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead><tr><th>Event</th><th>Type</th><th>Facility</th><th>Date</th><th>Capacity</th><th>Reserved</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @forelse ($events as $event)
                                <tr wire:key="event-{{ $event->id }}">
                                    <td class="fw-semibold">{{ $event->title }}</td>
                                    <td>{{ $event->category_label }}</td>
                                    <td>{{ $event->facility?->name ?? '—' }}</td>
                                    <td>{{ $event->date->format('M d') }}</td>
                                    <td>{{ $event->capacity ? number_format($event->capacity) : '—' }}</td>
                                    <td>{{ number_format((int) ($event->reserved_tickets ?? 0)) }}</td>
                                    <td><span class="badge {{ $dayBadgeClass($event) }}">{{ $event->status === 'confirmed' ? 'Confirmed' : 'Prep' }}</span></td>
                                    <td class="text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots"></i></button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li><button type="button" class="dropdown-item" wire:click="openTicketReservations({{ $event->id }})">View reservations ({{ (int) ($event->reserved_tickets ?? 0) }})</button></li>
                                                <li><button type="button" class="dropdown-item" wire:click="openEventPosterEditor({{ $event->id }})">Manage event poster</button></li>
                                                <li><hr class="dropdown-divider"></li>
                                                @if ($event->status === 'confirmed')
                                                    <li><button type="button" class="dropdown-item" wire:click="setEventStatus({{ $event->id }}, 'prep')">Move back to prep</button></li>
                                                @else
                                                    <li><button type="button" class="dropdown-item" wire:click="setEventStatus({{ $event->id }}, 'confirmed')">Mark confirmed</button></li>
                                                @endif
                                                <li><hr class="dropdown-divider"></li>
                                                <li><button type="button" class="dropdown-item text-danger" wire:click="deleteEvent({{ $event->id }})" wire:confirm="Delete {{ $event->title }}?">Delete event</button></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-secondary py-4">No events scheduled.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            <div class="panel mb-3">
                <h6 class="panel-title mb-3">Next fixture countdown</h6>
                @if ($nextEvent)
                    @php
                        $diff = now()->diff(\Carbon\Carbon::parse($nextEvent->date->format('Y-m-d') . ' ' . $nextEvent->start_time));
                        $salesPct = $nextEvent->capacity ? round(($nextEvent->tickets_sold / $nextEvent->capacity) * 100) : 0;
                    @endphp
                    <div class="text-center py-3">
                        <div class="font-mono fw-bold" style="font-size:2.4rem;color:var(--pitch-700);">{{ sprintf('%02d:%02d:%02d', $diff->days * 24 + $diff->h, $diff->i, $diff->s) }}</div>
                        <div class="text-secondary small">until {{ $nextEvent->title }}</div>
                    </div>
                    <div class="progress mb-2" style="height:6px;"><div class="progress-bar progress-bar-flood" style="width:{{ $salesPct }}%"></div></div>
                    <div class="d-flex justify-content-between small text-secondary">
                        <span>Ticket sales: {{ $salesPct }}%</span><span>{{ number_format($nextEvent->tickets_sold) }} / {{ number_format($nextEvent->capacity) }}</span>
                    </div>
                @else
                    <p class="text-secondary small mb-0">No upcoming fixtures scheduled.</p>
                @endif
            </div>
            @if ($nextEvent)
                <div class="panel">
                    <h6 class="panel-title mb-3">Event checklist &mdash; {{ $nextEvent->date->format('M d') }}</h6>
                    <div class="d-flex flex-column gap-2">
                        @foreach ($checklistItems as $item)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" wire:click="toggleChecklistItem({{ $item->id }})" @checked($item->is_done)>
                                <label class="form-check-label small">{{ $item->label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="newEventModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form wire:submit="scheduleEvent">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Schedule a new event</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Event name</label>
                                <input class="form-control @error('new_title') is-invalid @enderror" wire:model="new_title" placeholder="e.g. RTU vs Hearts of Oak">
                                @error('new_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Type</label>
                                <select class="form-select @error('new_type') is-invalid @enderror" wire:model="new_type">
                                    <option value="league_fixture">League fixture</option>
                                    <option value="athletics">Athletics</option>
                                    <option value="tournament">Tournament</option>
                                    <option value="youth">Youth</option>
                                    <option value="community">Community</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Facility</label>
                                <select class="form-select @error('new_facility_id') is-invalid @enderror" wire:model="new_facility_id">
                                    <option value="">Select…</option>
                                    @foreach ($facilities as $facility)
                                        <option value="{{ $facility->id }}" @disabled($facility->status === 'maintenance')>
                                            {{ $facility->name }}{{ $facility->status === 'maintenance' ? ' - Under maintenance' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('new_facility_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Date</label>
                                <input type="date" class="form-control @error('new_date') is-invalid @enderror" wire:model="new_date">
                                @error('new_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Starts</label>
                                <input type="time" class="form-control @error('new_start_time') is-invalid @enderror" wire:model="new_start_time">
                                @error('new_start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Ends</label>
                                <input type="time" class="form-control @error('new_end_time') is-invalid @enderror" wire:model="new_end_time">
                                @error('new_end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Expected attendance</label>
                                <input type="number" min="1" class="form-control @error('new_expected_attendance') is-invalid @enderror" wire:model="new_expected_attendance" placeholder="e.g. 20000">
                                @error('new_expected_attendance') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Ticket price (GH&#8373;)</label>
                                <input type="number" min="0" step="0.01" class="form-control @error('new_ticket_price') is-invalid @enderror" wire:model="new_ticket_price" placeholder="Optional">
                                @error('new_ticket_price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="modal fade" id="ticketReservationsModal" tabindex="-1" aria-labelledby="ticketReservationsModalTitle" wire:ignore.self>
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content rounded-4">
                                    <div class="modal-header border-0">
                                        <div>
                                            <h5 class="modal-title fw-bold" id="ticketReservationsModalTitle">Ticket reservations</h5>
                                            <p class="small text-secondary mb-0">{{ $ticketReservationEvent?->title }}</p>
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        @if ($ticketReservationNotice)
                                            <div class="alert alert-info py-2" role="status">{{ $ticketReservationNotice }}</div>
                                        @endif
                                        <div class="table-responsive">
                                            <table class="table table-modern align-middle mb-0">
                                                <thead><tr><th>Reference</th><th>Attendee</th><th>Email</th><th>Tickets</th><th>Payment</th><th></th></tr></thead>
                                                <tbody>
                                                    @forelse ($ticketReservations as $reservation)
                                                        <tr wire:key="ticket-reservation-{{ $reservation->id }}">
                                                            <td class="font-mono small">{{ $reservation->reservation_ref }}</td>
                                                            <td>{{ $reservation->contact_name }}</td>
                                                            <td><a href="mailto:{{ $reservation->contact_email }}">{{ $reservation->contact_email }}</a></td>
                                                            <td>{{ number_format($reservation->quantity) }}</td>
                                                            <td>{{ match ($reservation->payment_status) { 'paid' => 'Paid', 'pending' => 'Payment pending', 'failed' => 'Failed', default => 'Free' } }}</td>
                                                            <td class="text-end">
                                                                @if ($reservation->payment_status === 'paid')
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" disabled title="Process a refund before cancelling paid tickets">Paid</button>
                                                                @else
                                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" wire:click="cancelTicketReservation({{ $reservation->id }})" wire:confirm="Cancel this ticket reservation and return the tickets to availability?">
                                                                        Cancel
                                                                    </button>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr><td colspan="6" class="text-center text-secondary py-4">No active ticket reservations.</td></tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Close</button>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">Schedule Event</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade" id="eventPosterModal" tabindex="-1" aria-labelledby="eventPosterModalTitle" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            @if ($posterEvent)
                <form class="modal-content rounded-4" wire:submit="saveEventPoster">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title fw-bold" id="eventPosterModalTitle">Manage event poster</h5>
                            <p class="small text-secondary mb-0">{{ $posterEvent->title }}</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if ($posterImage && $posterImage->isPreviewable())
                            <img src="{{ $posterImage->temporaryUrl() }}" alt="Poster preview for {{ $posterEvent->title }}" class="w-100 rounded-3 mb-3" style="aspect-ratio:16/7;object-fit:cover;">
                        @elseif ($posterEvent->poster_url)
                            <img src="{{ $posterEvent->poster_url }}" alt="Poster for {{ $posterEvent->title }}" class="w-100 rounded-3 mb-3" style="aspect-ratio:16/7;object-fit:cover;">
                        @endif
                        <label for="eventPosterImage" class="form-label small fw-semibold">Upload poster image</label>
                        <input id="eventPosterImage" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('posterImage') is-invalid @enderror" wire:model="posterImage">
                        <div class="form-text">JPG, PNG or WebP, up to 5 MB. A wide image works best.</div>
                        @error('posterImage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="modal-footer border-0">
                        @if ($posterEvent->poster_path)
                            <button type="button" class="btn btn-outline-danger rounded-3 me-auto" wire:click="removeEventPoster" wire:confirm="Remove this event poster?">Remove poster</button>
                        @endif
                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled" wire:target="saveEventPoster,posterImage">
                            <span wire:loading.remove wire:target="saveEventPoster">Save poster</span>
                            <span wire:loading wire:target="saveEventPoster">Saving…</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
