<?php

namespace App\Services;

use App\Models\TicketReservation;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\URL;

class TicketQrCodeService
{
    public function verificationUrl(TicketReservation $reservation): string
    {
        return URL::signedRoute('tickets.purchase', [
            'reference' => $reservation->payment_reference,
        ]);
    }

    public function dataUri(string $contents): string
    {
        $qrCode = new QrCode(
            data: $contents,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 360,
            margin: 12,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(6, 61, 44),
            backgroundColor: new Color(255, 255, 255),
        );

        return (new SvgWriter)->write($qrCode)->getDataUri();
    }
}
