<div class="ticket-layout">
    <div class="ticket-container">
        <section class="ticket-intro" aria-labelledby="ticketPurchaseTitle">
            <span class="ticket-success-icon"><i class="bi bi-check2" aria-hidden="true"></i></span>
            <p class="ticket-eyebrow">{{ $reservation->checked_in_at ? 'Ticket checked in' : 'Payment successful' }}</p>
            <h1 id="ticketPurchaseTitle">{{ $reservation->checked_in_at ? 'Your ticket has been used' : 'Your ticket is confirmed' }}</h1>
            <p>{{ $reservation->checked_in_at ? 'This ticket was checked in at the event gate.' : 'Download your ticket and show its QR code to staff at the gate.' }}</p>
        </section>

        <article class="ticket-card">
            <div class="ticket-card-info">
                <span class="ticket-category">{{ $reservation->event->category_label }} · Official ticket</span>
                <h2>{{ $reservation->event->title }}</h2>
                <p class="ticket-venue"><i class="bi bi-geo-alt-fill me-2"
                        aria-hidden="true"></i>{{ $reservation->event->facility->name }}</p>

                @if ($reservation->event->poster_url)
                    <img class="ticket-poster" src="{{ $reservation->event->poster_url }}"
                        alt="Poster for {{ $reservation->event->title }}">
                @endif

                <dl class="ticket-details-grid">
                    <div class="ticket-detail">
                        <dt>Event date</dt>
                        <dd>{{ $reservation->event->date->format('M d, Y') }}</dd>
                    </div>
                    <div class="ticket-detail">
                        <dt>Start time</dt>
                        <dd>{{ \Carbon\Carbon::parse($reservation->event->start_time)->format('g:i A') }}</dd>
                    </div>
                    <div class="ticket-detail">
                        <dt>Number of tickets</dt>
                        <dd>{{ number_format($reservation->quantity) }}</dd>
                    </div>
                    <div class="ticket-detail">
                        <dt>Amount paid</dt>
                        <dd>
                            @if ($reservation->payment_currency === 'GHS')
                                GH&#8373;
                            @else
                                {{ $reservation->payment_currency }}
                            @endif
                            {{ number_format((float) $reservation->payment_amount, 2) }}
                        </dd>
                    </div>
                </dl>

                <div class="ticket-reference">
                    <span>Reservation reference</span>
                    <strong>{{ $reservation->reservation_ref }}</strong>
                </div>
            </div>

            <aside class="ticket-qr-panel" aria-label="Gate entry QR code">
                <div class="ticket-qr-frame">
                    <img src="{{ $qrCodeDataUri }}"
                        alt="QR code for verifying ticket {{ $reservation->reservation_ref }}" width="240"
                        height="240">
                </div>
                <h3>Show this QR at the gate</h3>
                <p>Staff can scan it to verify your paid ticket.</p>
                <span class="ticket-qr-status"><i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                    {{ $reservation->checked_in_at ? 'Already checked in' : 'Paid and valid' }}</span>
            </aside>
        </article>

        <div class="ticket-actions">
            <a href="{{ $downloadUrl }}" class="btn ticket-download-button">
                <i class="bi bi-download me-2" aria-hidden="true"></i>Download ticket PDF
            </a>
            <a href="{{ route('home') }}" class="btn ticket-home-button">
                <i class="bi bi-house-door me-2" aria-hidden="true"></i>Go to home
            </a>
        </div>

        <p class="ticket-save-note">Keep your ticket ready on your phone or bring a printed copy to the event.</p>
    </div>
</div>
