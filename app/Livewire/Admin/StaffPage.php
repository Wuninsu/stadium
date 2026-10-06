<?php

namespace App\Livewire\Admin;

use App\Models\Staff;
use Livewire\Attributes\Url;
use Livewire\Component;

class StaffPage extends Component
{
    #[Url]
    public string $department = 'All';

    protected array $departments = [
        'Groundskeeping' => 'groundskeeping',
        'Security' => 'security',
        'Medical' => 'medical',
        'Admin' => 'administration',
    ];

    public ?int $editingId = null;

    public string $name = '';

    public string $staff_department = 'groundskeeping';

    public string $role_title = '';

    public string $shift = '';

    public string $matchday_duty = '';

    public string $status = 'off_duty';

    public function setDepartment(string $department)
    {
        $this->department = $department;
    }

    public function createStaff()
    {
        $this->resetForm();

        if (isset($this->departments[$this->department])) {
            $this->staff_department = $this->departments[$this->department];
        }

        $this->dispatch('show-modal', id: 'staffModal');
    }

    public function editStaff(int $staffId)
    {
        $member = Staff::findOrFail($staffId);

        $this->resetValidation();
        $this->editingId = $member->id;
        $this->name = $member->name;
        $this->staff_department = $member->department;
        $this->role_title = $member->role_title;
        $this->shift = $member->shift;
        $this->matchday_duty = $member->matchday_duty ?? '';
        $this->status = $member->status;

        $this->dispatch('show-modal', id: 'staffModal');
    }

    public function saveStaff()
    {
        $this->validate([
            'name' => 'required|string|max:150',
            'staff_department' => 'required|in:administration,groundskeeping,security,medical',
            'role_title' => 'required|string|max:100',
            'shift' => 'required|string|max:100',
            'matchday_duty' => 'nullable|string|max:150',
            'status' => 'required|in:on_shift,off_duty',
        ], [], [
            'staff_department' => 'department',
            'role_title' => 'role',
        ]);

        $data = [
            'name' => $this->name,
            'department' => $this->staff_department,
            'role_title' => $this->role_title,
            'shift' => $this->shift,
            'matchday_duty' => $this->matchday_duty ?: null,
            'status' => $this->status,
        ];
        $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=0B6E4F&color=fff';

        if ($this->editingId) {
            $member = Staff::findOrFail($this->editingId);
            $member->update($member->name === $this->name ? $data : $data + ['avatar_url' => $avatarUrl]);
        } else {
            Staff::create($data + ['avatar_url' => $avatarUrl]);
        }

        $this->resetForm();
        $this->dispatch('hide-modal', id: 'staffModal');
    }

    public function toggleStatus(int $staffId)
    {
        $member = Staff::find($staffId);
        $member?->update(['status' => $member->status === 'on_shift' ? 'off_duty' : 'on_shift']);
    }

    public function deleteStaff(int $staffId)
    {
        Staff::whereKey($staffId)->delete();
    }

    protected function resetForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'staff_department', 'role_title', 'shift', 'matchday_duty', 'status']);
    }

    public function render()
    {
        $query = Staff::query();

        if ($this->department !== 'All' && isset($this->departments[$this->department])) {
            $query->where('department', $this->departments[$this->department]);
        }

        return view('livewire.admin.staff-page', [
            'staff' => $query->orderBy('name')->get(),
            'totalStaff' => Staff::count(),
            'onShift' => Staff::where('status', 'on_shift')->count(),
            'departmentCount' => Staff::distinct('department')->count('department'),
        ])->layout('layouts.app', [
            'title' => 'Staff & Roster',
            'searchPlaceholder' => 'Search staff…',
        ]);
    }
}
