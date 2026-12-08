<?php

namespace App\Livewire\Admin;

use App\Models\Facility;
use App\Models\FacilityMaintenanceLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FacilitiesPage extends AdminPage
{
    protected string $accessArea = 'facilities';

    protected array $typeIcons = [
        'pitch' => 'fa-solid fa-futbol',
        'track' => 'fa-solid fa-person-running',
        'gym' => 'fa-solid fa-dumbbell',
        'hall' => 'fa-solid fa-users',
    ];

    public ?int $editingId = null;

    public string $name = '';

    public string $type = 'pitch';

    public string $description = '';

    public $capacity = '';

    public $hourly_rate = '';

    public string $status = 'operational';

    public $utilisation_percent = 0;

    public string $next_maintenance_at = '';

    public $log_facility_id = '';

    public string $log_task = '';

    public string $log_assigned_to = '';

    public string $log_scheduled_at = '';

    public string $log_status = 'scheduled';

    protected function facilityRules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'type' => 'required|in:pitch,track,gym,hall',
            'description' => 'nullable|string|max:1000',
            'capacity' => 'nullable|integer|min:0',
            'hourly_rate' => 'required|numeric|min:0',
            'status' => 'required|in:operational,maintenance',
            'utilisation_percent' => 'required|integer|min:0|max:100',
            'next_maintenance_at' => 'nullable|date',
        ];
    }

    public function createFacility()
    {
        $this->resetFacilityForm();
        $this->dispatch('show-modal', id: 'facilityModal');
    }

    public function editFacility(int $facilityId)
    {
        $facility = Facility::findOrFail($facilityId);

        $this->resetValidation();
        $this->editingId = $facility->id;
        $this->name = $facility->name;
        $this->type = $facility->type;
        $this->description = $facility->description ?? '';
        $this->capacity = $facility->capacity ?? '';
        $this->hourly_rate = $facility->hourly_rate;
        $this->status = $facility->status;
        $this->utilisation_percent = $facility->utilisation_percent;
        $this->next_maintenance_at = $facility->next_maintenance_at?->toDateString() ?? '';

        $this->dispatch('show-modal', id: 'facilityModal');
    }

    public function saveFacility()
    {
        $data = $this->validate($this->facilityRules());

        $data['description'] = $data['description'] ?: null;
        $data['capacity'] = $data['capacity'] === '' ? null : $data['capacity'];
        $data['next_maintenance_at'] = $data['next_maintenance_at'] ?: null;
        $data['icon'] = $this->typeIcons[$data['type']];

        if ($this->editingId) {
            Facility::findOrFail($this->editingId)->update($data);
        } else {
            Facility::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        }

        $this->resetFacilityForm();
        $this->dispatch('hide-modal', id: 'facilityModal');
    }

    public function deleteFacility(int $facilityId)
    {
        $this->resetValidation('facilityDeletion');

        $deleted = DB::transaction(function () use ($facilityId) {
            $facility = Facility::query()->lockForUpdate()->findOrFail($facilityId);

            if (
                $facility->bookings()->exists()
                || $facility->events()->exists()
                || $facility->maintenanceLogs()->exists()
            ) {
                return false;
            }

            $facility->delete();

            return true;
        });

        if (! $deleted) {
            $this->addError('facilityDeletion', 'Facilities with booking, event, or maintenance history cannot be deleted.');
        }
    }

    public function createLog()
    {
        $this->resetValidation();
        $this->reset(['log_facility_id', 'log_task', 'log_assigned_to', 'log_scheduled_at', 'log_status']);
        $this->dispatch('show-modal', id: 'maintenanceModal');
    }

    public function saveLog()
    {
        $this->validate([
            'log_facility_id' => 'required|exists:facilities,id',
            'log_task' => 'required|string|max:255',
            'log_assigned_to' => 'required|string|max:150',
            'log_scheduled_at' => 'required|date',
            'log_status' => 'required|in:scheduled,in_progress,completed',
        ], [], [
            'log_facility_id' => 'facility',
            'log_task' => 'task',
            'log_assigned_to' => 'assignee',
            'log_scheduled_at' => 'scheduled date',
        ]);

        DB::transaction(function () {
            $facility = Facility::query()
                ->whereKey($this->log_facility_id)
                ->lockForUpdate()
                ->firstOrFail();

            FacilityMaintenanceLog::create([
                'facility_id' => $facility->id,
                'task' => $this->log_task,
                'assigned_to' => $this->log_assigned_to,
                'scheduled_at' => $this->log_scheduled_at,
                'status' => $this->log_status,
            ]);
        });

        $this->reset(['log_facility_id', 'log_task', 'log_assigned_to', 'log_scheduled_at', 'log_status']);
        $this->dispatch('hide-modal', id: 'maintenanceModal');
    }

    public function setLogStatus(int $logId, string $status)
    {
        if (in_array($status, ['scheduled', 'in_progress', 'completed'], true)) {
            FacilityMaintenanceLog::whereKey($logId)->update(['status' => $status]);
        }
    }

    public function deleteLog(int $logId)
    {
        FacilityMaintenanceLog::whereKey($logId)->delete();
    }

    protected function resetFacilityForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'type', 'description', 'capacity', 'hourly_rate', 'status', 'utilisation_percent', 'next_maintenance_at']);
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'facility';
        $slug = $base;
        $i = 2;

        while (Facility::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function render()
    {
        return view('livewire.admin.facilities-page', [
            'facilities' => Facility::orderBy('id')->get(),
            'logs' => FacilityMaintenanceLog::with('facility')->orderBy('scheduled_at')->get(),
        ])->layout('layouts.app', [
            'title' => 'Facilities',
            'searchPlaceholder' => 'Search facilities…',
        ]);
    }
}
