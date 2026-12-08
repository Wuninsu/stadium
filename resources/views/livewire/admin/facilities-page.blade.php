<div>
    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Facilities</div>
            <h3 class="fw-bold mb-0">Facilities</h3>
            <p class="text-secondary mb-0 small">Monitor condition, maintenance and availability of every bookable space.</p>
        </div>
        <button type="button" class="btn btn-flood rounded-3" wire:click="createFacility"><i class="bi bi-plus-lg me-1"></i>Add Facility</button>
    </div>

    @error('facilityDeletion')
        <div class="alert alert-warning" role="alert">{{ $message }}</div>
    @enderror

    <div class="row g-3">
        @forelse ($facilities as $facility)
            <div class="col-md-6 col-xl-3" wire:key="facility-{{ $facility->id }}">
                <div class="panel h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="icon-tile"><i class="{{ $facility->icon }}"></i></div>
                        <div class="d-flex align-items-center gap-1">
                            <span class="badge {{ $facility->status_badge_class }}">{{ ucfirst($facility->status) }}</span>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-link text-secondary p-0 px-1" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><button type="button" class="dropdown-item" wire:click="editFacility({{ $facility->id }})"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                                    <li><button type="button" class="dropdown-item text-danger" wire:click="deleteFacility({{ $facility->id }})" wire:confirm="Delete {{ $facility->name }}? Facilities with booking, event, or maintenance history cannot be deleted."><i class="bi bi-trash me-2"></i>Delete</button></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <h6 class="fw-bold mb-1">{{ $facility->name }}</h6>
                    <p class="text-secondary small mb-3">{{ $facility->description }}</p>
                    <div class="d-flex justify-content-between small mb-1"><span>Reported utilisation</span><span class="fw-semibold">{{ $facility->utilisation_percent }}%</span></div>
                    <div class="progress mb-3" style="height:6px;"><div class="progress-bar {{ $facility->utilisation_bar_class }}" style="width:{{ $facility->utilisation_percent }}%"></div></div>
                    <div class="d-flex justify-content-between small text-secondary">
                        @if ($facility->status === 'maintenance')
                            <span>Servicing</span>
                            <span>
                                @if ($facility->next_maintenance_at)
                                    {{ $facility->next_maintenance_at->lt(today()) ? 'Overdue since ' : 'Until ' }}{{ $facility->next_maintenance_at->format('M d') }}
                                @else
                                    —
                                @endif
                            </span>
                        @else
                            <span>{{ $facility->next_maintenance_at?->lt(today()) ? 'Maintenance overdue' : 'Next maintenance' }}</span>
                            <span>{{ $facility->next_maintenance_at?->format('M d') ?? '—' }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="panel text-center text-secondary py-4">No facilities yet. Add your first one.</div></div>
        @endforelse
    </div>

    <div class="panel mt-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="panel-title mb-0">Maintenance log</h6>
            <button type="button" class="btn btn-sm btn-outline-pitch rounded-3" wire:click="createLog" @disabled($facilities->isEmpty())><i class="bi bi-plus-lg me-1"></i>Schedule task</button>
        </div>
        <div class="table-responsive">
            <table class="table table-modern">
                <thead><tr><th>Facility</th><th>Task</th><th>Assigned to</th><th>Scheduled</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id }}">
                            <td class="fw-semibold">{{ $log->facility?->name ?? '—' }}</td>
                            <td>{{ $log->task }}</td>
                            <td>{{ $log->assigned_to }}</td>
                            <td>{{ $log->scheduled_at->format('M d') }}</td>
                            <td><span class="badge {{ $log->status_badge_class }}">{{ $log->status_label }}</span></td>
                            <td class="text-end">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        @foreach (['scheduled' => 'Mark scheduled', 'in_progress' => 'Mark in progress', 'completed' => 'Mark completed'] as $value => $label)
                                            @if ($log->status !== $value)
                                                <li><button type="button" class="dropdown-item" wire:click="setLogStatus({{ $log->id }}, '{{ $value }}')">{{ $label }}</button></li>
                                            @endif
                                        @endforeach
                                        <li><hr class="dropdown-divider"></li>
                                        <li><button type="button" class="dropdown-item text-danger" wire:click="deleteLog({{ $log->id }})" wire:confirm="Remove this maintenance task?">Delete</button></li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No maintenance scheduled.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="facilityModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4">
                <form wire:submit="saveFacility">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">{{ $editingId ? 'Edit facility' : 'Add a facility' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Name</label>
                                <input class="form-control @error('name') is-invalid @enderror" wire:model="name" placeholder="e.g. Training Pitch B">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Type</label>
                                <select class="form-select @error('type') is-invalid @enderror" wire:model="type">
                                    <option value="pitch">Pitch</option>
                                    <option value="track">Track</option>
                                    <option value="gym">Gym</option>
                                    <option value="hall">Hall</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Description</label>
                                <textarea class="form-control @error('description') is-invalid @enderror" rows="2" wire:model="description"></textarea>
                                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Capacity</label>
                                <input type="number" min="0" class="form-control @error('capacity') is-invalid @enderror" wire:model="capacity" placeholder="e.g. 500">
                                @error('capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Hourly rate (GH&#8373;)</label>
                                <input type="number" min="0" step="0.01" class="form-control @error('hourly_rate') is-invalid @enderror" wire:model="hourly_rate" placeholder="e.g. 250">
                                @error('hourly_rate') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Reported utilisation (%)</label>
                                <input type="number" min="0" max="100" class="form-control @error('utilisation_percent') is-invalid @enderror" wire:model="utilisation_percent">
                                @error('utilisation_percent') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">Manually maintained; not calculated from bookings.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" wire:model="status">
                                    <option value="operational">Operational</option>
                                    <option value="maintenance">Under maintenance</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Next maintenance</label>
                                <input type="date" class="form-control @error('next_maintenance_at') is-invalid @enderror" wire:model="next_maintenance_at">
                                @error('next_maintenance_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">{{ $editingId ? 'Save changes' : 'Add Facility' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="maintenanceModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form wire:submit="saveLog">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Schedule maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Facility</label>
                            <select class="form-select @error('log_facility_id') is-invalid @enderror" wire:model="log_facility_id">
                                <option value="">Select…</option>
                                @foreach ($facilities as $facility)
                                    <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                                @endforeach
                            </select>
                            @error('log_facility_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Task</label>
                            <input class="form-control @error('log_task') is-invalid @enderror" wire:model="log_task" placeholder="e.g. Re-line pitch markings">
                            @error('log_task') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Assigned to</label>
                                <input class="form-control @error('log_assigned_to') is-invalid @enderror" wire:model="log_assigned_to" placeholder="e.g. Grounds team">
                                @error('log_assigned_to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Scheduled for</label>
                                <input type="date" class="form-control @error('log_scheduled_at') is-invalid @enderror" wire:model="log_scheduled_at">
                                @error('log_scheduled_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Status</label>
                                <select class="form-select" wire:model="log_status">
                                    <option value="scheduled">Scheduled</option>
                                    <option value="in_progress">In progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
