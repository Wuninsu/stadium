<?php

namespace App\Http\Controllers;

use App\Models\TicketReservation;
use App\Services\TicketQrCodeService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class TicketDownloadController
{
    public function __invoke(string $reference, TicketQrCodeService $qrCodes): Response
    {
        $reservation = TicketReservation::query()
            ->with(['event.facility'])
            ->where('payment_reference', $reference)
            ->where('payment_status', 'paid')
            ->where('status', 'reserved')
            ->firstOrFail();

        $options = new Options;
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsHtml5ParserEnabled(true);

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('tickets.pdf', [
            'reservation' => $reservation,
            'qrCodeDataUri' => $qrCodes->dataUri($qrCodes->verificationUrl($reservation)),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'attachment; filename="stadium-ticket-'.$reservation->reservation_ref.'.pdf"',
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
