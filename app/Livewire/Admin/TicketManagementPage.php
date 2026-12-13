<?php

namespace App\Livewire\Admin;

use App\Models\TicketReservation;
use App\Services\TicketReservationAdminService;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class TicketManagementPage extends AdminPage
{
    use WithPagination;

    protected string $accessArea = 'tickets';

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = 'reserved';

    #[Url]
    public string $paymentStatus = 'all';

    public ?string $notice = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedPaymentStatus(): void
    {
        $this->resetPage();
    }

    public function cancelReservation(int $reservationId): void
    {
        $result = app(TicketReservationAdminService::class)->cancel($reservationId);

        $this->notice = match ($result) {
            'cancelled' => 'Reservation cancelled and tickets returned to availability.',
            'paid' => 'Paid reservations cannot be cancelled until a refund has been processed.',
            default => 'This reservation was already cancelled.',
        };
    }

    public function render()
    {
        $reservations = TicketReservation::query()
            ->with(['event', 'checkedInBy'])
            ->when(
                in_array($this->status, ['reserved', 'cancelled'], true),
                fn ($query) => $query->where('status', $this->status),
            )
            ->when(
                in_array($this->paymentStatus, ['not_required', 'pending', 'paid', 'failed'], true),
                fn ($query) => $query->where('payment_status', $this->paymentStatus),
            )
            ->when(trim($this->search) !== '', function ($query): void {
                $search = '%'.trim($this->search).'%';
                $query->where(function ($query) use ($search): void {
                    $query->where('reservation_ref', 'like', $search)
                        ->orWhere('contact_name', 'like', $search)
                        ->orWhere('contact_email', 'like', $search)
                        ->orWhereHas('event', fn ($eventQuery) => $eventQuery->where('title', 'like', $search));
                });
            })
            ->latest()
            ->paginate(15);

        return view('livewire.admin.ticket-management-page', [
            'reservations' => $reservations,
            'counts' => [
                'reserved' => TicketReservation::query()->where('status', 'reserved')->count(),
                'cancelled' => TicketReservation::query()->where('status', 'cancelled')->count(),
            ],
        ])->layout('layouts.app', ['title' => 'Manage Tickets']);
    }
}
