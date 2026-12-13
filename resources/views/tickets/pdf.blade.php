<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 32px; }
        body { color: #10231c; font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        .ticket { border: 1px solid #d6e2da; border-radius: 18px; overflow: hidden; }
        .header { background: #063d2c; color: #fff; padding: 24px 28px; }
        .brand { color: #ffc72c; font-size: 11px; font-weight: bold; letter-spacing: 2px; }
        .header-title { color: #fff; font-size: 24px; margin: 12px 0 4px; }
        .header-note { color: #e3f3ec; font-size: 11px; margin: 0; }
        .content { padding: 26px 28px; }
        .event-title { color: #063d2c; font-size: 20px; margin: 0 0 5px; }
        .venue { color: #4b615a; margin: 0 0 22px; }
        table { border-collapse: collapse; width: 100%; }
        .details td { border-top: 1px solid #e1eae4; padding: 12px 8px 12px 0; vertical-align: top; width: 50%; }
        .label { color: #7c8f87; display: block; font-size: 9px; font-weight: bold; letter-spacing: 1px; margin-bottom: 5px; text-transform: uppercase; }
        .value { color: #10231c; font-size: 13px; font-weight: bold; }
        .qr-section { background: #f6f9f6; border-top: 1px dashed #b6c8bd; padding: 22px 28px; text-align: center; }
        .qr-section img { height: 190px; width: 190px; }
        .qr-title { color: #063d2c; font-size: 14px; font-weight: bold; margin: 8px 0 4px; }
        .qr-note { color: #4b615a; font-size: 10px; margin: 0; }
        .reference { color: #4b615a; font-size: 10px; margin-top: 18px; }
    </style>
</head>
<body>
    <article class="ticket">
        <header class="header">
            <div class="brand">ALIU MAHAMA SPORTS STADIUM</div>
            <h1 class="header-title">Official event ticket</h1>
            <p class="header-note">Payment confirmed - present this ticket at the gate.</p>
        </header>

        <section class="content">
            <h2 class="event-title">{{ $reservation->event->title }}</h2>
            <p class="venue">{{ $reservation->event->facility->name }}</p>

            <table class="details">
                <tr>
                    <td><span class="label">Event date</span><span class="value">{{ $reservation->event->date->format('M d, Y') }}</span></td>
                    <td><span class="label">Start time</span><span class="value">{{ \Carbon\Carbon::parse($reservation->event->start_time)->format('g:i A') }}</span></td>
                </tr>
                <tr>
                    <td><span class="label">Tickets</span><span class="value">{{ number_format($reservation->quantity) }}</span></td>
                    <td><span class="label">Amount paid</span><span class="value">{{ $reservation->payment_currency }} {{ number_format((float) $reservation->payment_amount, 2) }}</span></td>
                </tr>
                <tr>
                    <td colspan="2"><span class="label">Reservation reference</span><span class="value">{{ $reservation->reservation_ref }}</span></td>
                </tr>
            </table>
        </section>

        <section class="qr-section">
            <img src="{{ $qrCodeDataUri }}" alt="Ticket verification QR code">
            <p class="qr-title">Show this QR code to gate staff</p>
            <p class="qr-note">Staff can scan the code to verify this paid ticket.</p>
        </section>
    </article>
</body>
</html>
