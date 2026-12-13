<?php

namespace App\Livewire\Public;

use App\Models\TicketReservation;
use App\Services\TicketQrCodeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TicketPurchasePage extends Component
{
    #[Locked]
    public string $reference;

    public function mount(string $reference): void
    {
        $this->reference = $reference;
    }

    public function render(TicketQrCodeService $qrCodes): View
    {
        $reservation = TicketReservation::query()
            ->with(['event.facility'])
            ->where('payment_reference', $this->reference)
            ->where('payment_status', 'paid')
            ->where('status', 'reserved')
            ->firstOrFail();

        return view('livewire.public.ticket-purchase-page', [
            'reservation' => $reservation,
            'qrCodeDataUri' => $qrCodes->dataUri($qrCodes->verificationUrl($reservation)),
            'downloadUrl' => URL::signedRoute('tickets.purchase.download', [
                'reference' => $reservation->payment_reference,
            ]),
        ])->layout('layouts.ticket', ['title' => 'Ticket purchase confirmation']);
    }
}
