<?php

namespace App\Livewire\Admin;

class TicketVerificationPage extends AdminPage
{
    protected string $accessArea = 'tickets';

    public function render()
    {
        return view('livewire.admin.ticket-verification-page')
            ->layout('layouts.ticket-verification', ['title' => 'Gate Ticket Verification']);
    }
}
