<?php

namespace App\Livewire\Admin;

use App\Support\AdminAccess;
use Livewire\Component;

abstract class AdminPage extends Component
{
    protected string $accessArea = 'full';

    public function boot(): void
    {
        abort_unless(AdminAccess::allows(auth()->user(), $this->accessArea), 403);
    }
}
