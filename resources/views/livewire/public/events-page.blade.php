<div>
    @if ($reservationReference)
        <div class="container pt-4">
            <div class="alert alert-success mb-0" role="status">
                Reservation confirmed. Reference: <strong>{{ $reservationReference }}</strong>.
            </div>
        </div>
    @endif
    @if (session('payment_success'))
        <div class="container pt-4">
            <div class="alert alert-success mb-0" role="status">{{ session('payment_success') }}</div>
        </div>
    @endif
    @if (session('payment_error'))
        <div class="container pt-4">
            <div class="alert alert-warning mb-0" role="alert">{{ session('payment_error') }}</div>
        </div>
    @endif

    <header class="hero py-5">
        <div class="container position-relative py-4" style="z-index:2;">
            <span class="eyebrow"><span class="dot"></span> Calendar</span>
            <h1 class="fw-bold text-white mt-3 mb-2" style="font-family:'Space Grotesk',sans-serif;">Fixtures &amp; Events</h1>
            <p class="mb-0" style="color:rgba(255,255,255,.8);">Every match, meet and public event at the stadium this season.</p>
        </div>
        <div class="pitch-lines"></div>
    </header>

    <section class="py-5 bg-white">
        <div class="container">

            <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
                <ul class="nav nav-pills-soft flex-wrap gap-1">
                    @foreach (['All', 'Football', 'Athletics', 'Community'] as $option)
                        <li class="nav-item">
                            <button type="button" wire:click="setFilter('{{ $option }}')" class="nav-link {{ $filter === $option ? 'active' : '' }}">{{ $option }}</button>
                        </li>
                    @endforeach
                </ul>
                <div class="ms-auto d-flex gap-2">
                    <div class="input-group" style="max-width:260px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" wire:model.live.debounce.400ms="search" class="form-control border-start-0" placeholder="Search fixtures…">
                    </div>
                </div>
            </div>

            <div class="row g-4">
                @forelse ($events as $event)
                    @php
                        $reservedTickets = (int) ($event->reserved_tickets ?? 0);
                        $attendingCount = $event->tickets_sold + $reservedTickets;
                        $remainingTickets = $event->capacity === null
                            ? null
                            : max(0, $event->capacity - $attendingCount);
                        $eventEnded = $event->date->lt(today());
                        $eventSoldOut = $event->ticket_status === 'sold_out'
                            || ($remainingTickets !== null && $remainingTickets === 0);
                    @endphp
                    <div class="col-lg-6">
                        <div class="event-card h-100">
                            @if ($event->poster_url)
                                <img class="event-poster-image" src="{{ $event->poster_url }}" alt="Poster for {{ $event->title }}" loading="lazy" decoding="async">
                            @else
                                <div class="event-poster-fallback" role="img" aria-label="Event poster for {{ $event->title }}">
                                    <span class="event-poster-label"><i class="bi bi-ticket-perforated-fill me-2" aria-hidden="true"></i>{{ $event->category_label }} · Event day</span>
                                    <strong>{{ $event->title }}</strong>
                                    <span class="event-poster-venue">{{ $event->facility->name }}</span>
                                </div>
                            @endif
                            <div class="p-3 d-flex gap-3">
                                <div class="event-date"><div class="d">{{ $event->date->format('d') }}</div><div class="m">{{ $event->date->format('M') }}</div></div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start">
                                        @if ($eventEnded)
                                            <span class="badge badge-soft-grey mb-2">Event ended</span>
                                        @else
                                            <span class="badge badge-status-{{ $eventSoldOut ? 'full' : $event->public_status }} mb-2">{{ $eventSoldOut ? 'Sold out' : $event->public_status_label }}</span>
                                        @endif
                                        <span class="badge badge-soft-grey"><i class="bi bi-people me-1"></i>{{ number_format($attendingCount) }} going</span>
                                    </div>
                                    <h5 class="fw-bold mb-1">{{ $event->title }}</h5>
                                    <p class="text-secondary small mb-3">{{ $event->category_label }} &middot; {{ $event->facility->name }}</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-secondary"><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($event->start_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($event->end_time)->format('g:i A') }}</small>
                                        @if ($eventEnded)
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" disabled>Event ended</button>
                                        @elseif ($eventSoldOut)
                                            <button type="button" class="btn btn-sm btn-outline-pitch rounded-3" disabled title="Waitlists are not available yet">Waitlist</button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-pitch rounded-3" wire:click="openTicketReservation({{ $event->id }})">Get tickets</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center text-secondary py-5">No fixtures match that search right now.</div>
                @endforelse
            </div>

            <div class="d-flex justify-content-center mt-5">
                {{ $events->links() }}
            </div>
        </div>
    </section>

    <div class="modal fade" id="ticketReservationModal" tabindex="-1" aria-labelledby="ticketReservationModalTitle" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            @if ($reservationEvent)
                <form class="modal-content rounded-4" wire:submit="reserveTickets">
                    <div class="modal-header border-0">
                        <div>
                            <h5 class="modal-title fw-bold" id="ticketReservationModalTitle">Reserve tickets</h5>
                            <p class="small text-secondary mb-0">{{ $reservationEvent->title }} · {{ $reservationEvent->date->format('M d, Y') }}</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small" role="note">
                            @if ((float) ($reservationEvent->ticket_price ?? 0) > 0)
                                Listed price: GH&#8373;{{ number_format((float) $reservationEvent->ticket_price, 2) }} per ticket.
                                Total: GH&#8373;{{ number_format((float) $reservationEvent->ticket_price * $reservationQuantity, 2) }}.
                                You will be redirected to a secure payment page to complete checkout.
                            @else
                                No payment is required for these tickets.
                            @endif
                        </div>
                        <div class="mb-3">
                            <label for="ticketReservationName" class="form-label small fw-semibold">Your name</label>
                            <input id="ticketReservationName" type="text" class="form-control @error('reservationName') is-invalid @enderror" wire:model="reservationName" autocomplete="name">
                            @error('reservationName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="ticketReservationEmail" class="form-label small fw-semibold">Email address</label>
                            <input id="ticketReservationEmail" type="email" class="form-control @error('reservationEmail') is-invalid @enderror" wire:model="reservationEmail" autocomplete="email">
                            @error('reservationEmail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="ticketReservationQuantity" class="form-label small fw-semibold">Number of tickets</label>
                            <input id="ticketReservationQuantity" type="number" min="1" max="10" class="form-control @error('reservationQuantity') is-invalid @enderror" wire:model.live="reservationQuantity">
                            <div class="form-text">Reserve 1–10 tickets, subject to availability.</div>
                            @error('reservationQuantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-pitch rounded-3" wire:loading.attr="disabled" wire:target="reserveTickets">
                            <span wire:loading.remove wire:target="reserveTickets">{{ (float) ($reservationEvent->ticket_price ?? 0) > 0 ? 'Continue to payment' : 'Reserve tickets' }}</span>
                            <span wire:loading wire:target="reserveTickets">{{ (float) ($reservationEvent->ticket_price ?? 0) > 0 ? 'Starting checkout…' : 'Saving…' }}</span>
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
