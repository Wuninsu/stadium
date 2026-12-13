<main class="gate-checkin-shell">
    <header class="gate-heading">
        <div>
            <h1>Ticket verification</h1>
            <p class="gate-heading-copy">Scan a ticket once to check it in. Previously used or unpaid tickets are declined.</p>
        </div>
        <a class="gate-dashboard-link" href="{{ route(\App\Support\AdminAccess::landingRoute(auth()->user())) }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Back to dashboard</span>
        </a>
    </header>

    <section class="gate-verification-grid" data-ticket-scanner
        data-verify-url="{{ route('admin.tickets.verify.scan') }}"
        data-csrf-token="{{ csrf_token() }}">
        <div class="gate-card gate-camera-card">
            <div class="gate-card-heading">
                <span class="gate-step">01</span>
                <div>
                    <h2>Scan ticket QR</h2>
                    <p>Position the QR code inside the frame.</p>
                </div>
            </div>

            <div class="ticket-scanner-video-wrap gate-video-wrap">
                <video data-ticket-video autoplay muted playsinline aria-label="Camera view for scanning ticket QR codes"></video>
                <div class="ticket-scanner-frame" aria-hidden="true"></div>
                <div class="gate-camera-placeholder" aria-hidden="true">
                    <i class="bi bi-qr-code-scan"></i>
                    <span>Camera preview</span>
                </div>
            </div>
            <div class="gate-camera-controls">
                <button type="button" class="btn gate-camera-button" data-ticket-start>
                    <i class="bi bi-camera me-2" aria-hidden="true"></i>Start camera
                </button>
                <span class="gate-scanner-status" data-ticket-scanner-status role="status">Camera not started.</span>
            </div>
        </div>

        <aside class="gate-side-column">
            <div class="gate-card gate-manual-card">
                <div class="gate-card-heading">
                    <span class="gate-step">02</span>
                    <div>
                        <h2>Manual verification</h2>
                        <p>Use the reference printed on the ticket.</p>
                    </div>
                </div>
                <form data-ticket-manual-form>
                    <label for="ticketCode" class="form-label">Reservation reference or signed QR URL</label>
                    <div class="gate-manual-input">
                        <input id="ticketCode" name="ticket_code" class="form-control" autocomplete="off" maxlength="2048"
                            placeholder="e.g. RSV-AB12CD34" required>
                        <button class="btn gate-verify-button" type="submit" data-ticket-submit aria-label="Verify ticket code">
                            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="gate-input-hint">Only paid, active tickets can be checked in.</p>
                </form>
            </div>

            <div class="gate-verification-result d-none" data-ticket-result role="status" aria-live="polite">
                <div class="gate-result-icon" aria-hidden="true"><i class="bi bi-check2"></i></div>
                <div>
                    <h2 data-ticket-result-title></h2>
                    <p data-ticket-result-message></p>
                    <div class="gate-result-details" data-ticket-result-details></div>
                </div>
            </div>

            <div class="gate-security-note">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <p>Each ticket can be checked in only once. Duplicate scans are recorded and rejected.</p>
            </div>
        </aside>
    </section>
</main>
