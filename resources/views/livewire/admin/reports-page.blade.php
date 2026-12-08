<div>
    @php
        $purposeLabel = fn ($key) => match ($key) {
            'league_fixture' => 'League fixtures',
            'training' => 'Training',
            'community_event' => 'Community events',
            'private_function' => 'Private functions',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    @endphp

    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Reports &amp; Analytics</div>
            <h3 class="fw-bold mb-0">Reports &amp; Analytics</h3>
            <p class="text-secondary mb-0 small">Booking amounts, recorded ticket sales and scheduled event activity for the selected period.</p>
        </div>
        <div class="d-flex gap-2">
            <select class="form-select w-auto" wire:model.live="period"><option value="6m">Last 6 months</option><option value="year">This year</option><option value="last_year">Last year</option></select>
            <button type="button" class="btn btn-outline-pitch rounded-3" onclick="window.print()"><i class="bi bi-download me-1"></i>Export PDF</button>
        </div>
    </div>
    <p class="text-secondary small mb-3">Booking amounts include pending and confirmed reservations; cancelled bookings are excluded. Ticket counts are recorded sales, not gate attendance or verified payments.</p>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">GH&#8373;{{ number_format($totalBookingAmount, 2) }}</div><div class="stat-label">Non-cancelled booking amount</div></div><div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-cash-stack"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">{{ number_format($recordedTicketsSold) }}</div><div class="stat-label">Recorded tickets sold</div></div><div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-people-fill"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">{{ $eventsScheduled }}</div><div class="stat-label">Events scheduled</div></div><div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-calendar2-week"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">GH&#8373;{{ number_format($averageBookingAmount, 2) }}</div><div class="stat-label">Average booking amount</div></div><div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-graph-up"></i></div></div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="panel h-100">
                <h6 class="panel-title mb-3">Booking amount by facility</h6>
                <div wire:ignore wire:key="rev-{{ $period }}">
                    <canvas id="revByFacility" height="110"
                        data-labels="{{ $monthLabels->toJson() }}"
                        data-datasets="{{ $facilities->values()->map(fn ($f, $i) => ['label' => $f->name, 'data' => $bookingAmountsByFacility[$i]])->toJson() }}"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="panel h-100">
                <h6 class="panel-title mb-3">Booking purpose split</h6>
                <div wire:ignore wire:key="purpose-{{ $period }}">
                    <canvas id="purposeChart" height="180"
                        data-labels="{{ $purposeSplit->keys()->map($purposeLabel)->toJson() }}"
                        data-values="{{ $purposeSplit->values()->toJson() }}"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="panel h-100">
                <h6 class="panel-title mb-3">Recorded ticket sales trend</h6>
                <div wire:ignore wire:key="ticket-sales-{{ $period }}">
                    <canvas id="ticketSalesChart" height="140"
                        data-labels="{{ $monthLabels->toJson() }}"
                        data-values="{{ $ticketSalesTrend->toJson() }}"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel h-100">
                <h6 class="panel-title mb-3">Events by estimated ticket value</h6>
                <div class="table-responsive">
                    <table class="table table-modern">
                        <thead><tr><th>Event</th><th>Recorded tickets sold</th><th>Estimated ticket value</th></tr></thead>
                        <tbody>
                            @forelse ($topEvents as $event)
                                <tr>
                                    <td class="fw-semibold">{{ $event->title }}</td>
                                    <td>{{ number_format($event->tickets_sold) }}</td>
                                    <td class="font-mono">
                                        @if ($event->estimated_ticket_value === null)
                                            Not priced
                                        @else
                                            GH&#8373;{{ number_format($event->estimated_ticket_value, 2) }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-secondary py-4">No events recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            (function () {
                function boot() {
                    if (!window.StadiumTheme || !window.Chart) {
                        return;
                    }

                    var t = window.StadiumTheme;
                    var palette = [t.pitch700, t.flood400, t.pitch500, t.line];

                    var revCanvas = document.getElementById('revByFacility');
                    if (revCanvas && window.Chart && !revCanvas.dataset.rendered) {
                        revCanvas.dataset.rendered = '1';
                        var datasets = JSON.parse(revCanvas.dataset.datasets).map(function (d, i) {
                            return Object.assign(d, { backgroundColor: palette[i % palette.length], stack: 's' });
                        });
                        new Chart(revCanvas, {
                            type: 'bar',
                            data: { labels: JSON.parse(revCanvas.dataset.labels), datasets: datasets },
                            options: { responsive: true, scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, grid: { color: t.line } } }, plugins: { legend: { position: 'top', align: 'end' } } }
                        });
                    }

                    var purposeCanvas = document.getElementById('purposeChart');
                    if (purposeCanvas && window.Chart && !purposeCanvas.dataset.rendered) {
                        purposeCanvas.dataset.rendered = '1';
                        new Chart(purposeCanvas, {
                            type: 'pie',
                            data: { labels: JSON.parse(purposeCanvas.dataset.labels), datasets: [{ data: JSON.parse(purposeCanvas.dataset.values), backgroundColor: palette, borderWidth: 0 }] },
                            options: { plugins: { legend: { position: 'bottom' } } }
                        });
                    }

                    var ticketSalesCanvas = document.getElementById('ticketSalesChart');
                    if (ticketSalesCanvas && window.Chart && !ticketSalesCanvas.dataset.rendered) {
                        ticketSalesCanvas.dataset.rendered = '1';
                        new Chart(ticketSalesCanvas, {
                            type: 'line',
                            data: { labels: JSON.parse(ticketSalesCanvas.dataset.labels), datasets: [{ label: 'Recorded tickets sold', data: JSON.parse(ticketSalesCanvas.dataset.values), borderColor: t.pitch700, backgroundColor: 'rgba(11,110,79,.12)', fill: true, tension: .4 }] },
                            options: { plugins: { legend: { display: false } }, scales: { y: { grid: { color: t.line } } } }
                        });
                    }
                }

                document.addEventListener('DOMContentLoaded', boot);
                document.addEventListener('livewire:navigated', boot);
                boot();

                // Period change swaps the chart canvases (new wire:key); draw the fresh ones.
                function listen() { Livewire.on('reports-updated', function () { requestAnimationFrame(boot); }); }
                if (window.Livewire) { listen(); } else { document.addEventListener('livewire:init', listen); }
            })();
        </script>
    @endpush
</div>
