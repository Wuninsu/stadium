<div>
    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Staff &amp; Roster</div>
            <h3 class="fw-bold mb-0">Staff &amp; Roster</h3>
            <p class="text-secondary mb-0 small">Manage stadium personnel, shifts and matchday assignments.</p>
        </div>
        <button type="button" class="btn btn-flood rounded-3" wire:click="createStaff"><i class="bi bi-person-plus me-1"></i>Add Staff Member</button>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">{{ $totalStaff }}</div><div class="stat-label">Total staff</div></div><div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-people"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">{{ $onShift }}</div><div class="stat-label">On shift today</div></div><div class="stat-icon" style="background:#FFF3D6;color:var(--flood-600);"><i class="bi bi-person-check"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">{{ $departmentCount }}</div><div class="stat-label">Departments</div></div><div class="stat-icon" style="background:var(--pitch-100);color:var(--pitch-700);"><i class="bi bi-diagram-3"></i></div></div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat-card"><div><div class="stat-value">N/A</div><div class="stat-label">Open positions</div><div class="text-secondary small">Vacancy tracking is unavailable.</div></div><div class="stat-icon" style="background:#FBE7E7;color:var(--danger);"><i class="bi bi-briefcase"></i></div></div>
        </div>
    </div>

    <div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <ul class="nav nav-pills-soft gap-1">
                @foreach (['All' => 'All staff', 'Groundskeeping' => 'Groundskeeping', 'Security' => 'Security', 'Medical' => 'Medical', 'Admin' => 'Admin'] as $key => $label)
                    <li class="nav-item">
                        <button type="button" wire:click="setDepartment('{{ $key }}')" class="nav-link {{ $department === $key ? 'active' : '' }}">{{ $label }}</button>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead><tr><th>Staff</th><th>Department</th><th>Role</th><th>Shift</th><th>Matchday duty</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($staff as $member)
                        <tr wire:key="staff-{{ $member->id }}">
                            <td><div class="d-flex align-items-center gap-2"><img class="row-avatar" src="{{ $member->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($member->name) }}">{{ $member->name }}</div></td>
                            <td>{{ $member->department_label }}</td>
                            <td>{{ $member->role_title }}</td>
                            <td>{{ $member->shift }}</td>
                            <td>{{ $member->matchday_duty ?? '—' }}</td>
                            <td><span class="badge {{ $member->status_badge_class }}">{{ $member->status_label }}</span></td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><button type="button" class="dropdown-item" wire:click="editStaff({{ $member->id }})"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                        <li><button type="button" class="dropdown-item" wire:click="toggleStatus({{ $member->id }})"><i class="bi bi-arrow-repeat me-2"></i>{{ $member->status === 'on_shift' ? 'Mark off duty' : 'Mark on shift' }}</button></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><button type="button" class="dropdown-item text-danger" wire:click="deleteStaff({{ $member->id }})" wire:confirm="Remove {{ $member->name }} from staff?"><i class="bi bi-trash me-2"></i>Remove</button></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-secondary py-4">No staff in this department.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="staffModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form wire:submit="saveStaff">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">{{ $editingId ? 'Edit staff member' : 'Add a staff member' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full name</label>
                            <input class="form-control @error('name') is-invalid @enderror" wire:model="name">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Department</label>
                                <select class="form-select @error('staff_department') is-invalid @enderror" wire:model="staff_department">
                                    <option value="groundskeeping">Groundskeeping</option>
                                    <option value="security">Security</option>
                                    <option value="medical">Medical</option>
                                    <option value="administration">Administration</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Role</label>
                                <input class="form-control @error('role_title') is-invalid @enderror" wire:model="role_title" placeholder="e.g. Steward">
                                @error('role_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Shift</label>
                                <input class="form-control @error('shift') is-invalid @enderror" wire:model="shift" list="shiftOptions" placeholder="e.g. Mon-Fri, 8AM-6PM">
                                <datalist id="shiftOptions">
                                    <option value="Mon-Fri, 8AM-6PM"><option value="Daily, 6AM-2PM"><option value="Matchday only">
                                </datalist>
                                @error('shift') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" wire:model="status">
                                    <option value="off_duty">Off duty</option>
                                    <option value="on_shift">On shift</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Matchday duty <span class="text-secondary fw-normal">(optional)</span></label>
                                <input class="form-control @error('matchday_duty') is-invalid @enderror" wire:model="matchday_duty" placeholder="e.g. Gate B stewarding">
                                @error('matchday_duty') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">{{ $editingId ? 'Save changes' : 'Add Staff Member' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
