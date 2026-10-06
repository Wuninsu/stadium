<div>
    <div class="page-header d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="crumb mb-1">Admin / Teams &amp; Players</div>
            <h3 class="fw-bold mb-0">Teams &amp; Players</h3>
            <p class="text-secondary mb-0 small">Manage resident clubs, academy squads and player rosters.</p>
        </div>
        <button type="button" class="btn btn-flood rounded-3" wire:click="createTeam"><i class="bi bi-plus-lg me-1"></i>Add Team</button>
    </div>

    <div class="row g-3 mb-3">
        @forelse ($teams as $team)
            <div class="col-md-6 col-xl-4" wire:key="team-{{ $team->id }}">
                <div class="panel h-100 d-flex align-items-center gap-2" style="{{ $selectedTeam && $selectedTeam->id === $team->id ? 'border-color:var(--pitch-500);' : '' }}">
                    <div class="d-flex align-items-center gap-3 flex-grow-1" role="button" wire:click="selectTeam({{ $team->id }})" style="cursor:pointer;min-width:0;">
                        <img src="{{ $team->logo_url }}" class="rounded-3" width="64" height="64" alt="">
                        <div class="flex-grow-1" style="min-width:0;">
                            <h6 class="fw-bold mb-0 text-truncate">{{ $team->name }}</h6>
                            <span class="text-secondary small">{{ $team->category }} &middot; {{ $team->players_count }} {{ $team->roster_noun }}</span>
                        </div>
                        <span class="badge {{ $team->type_badge_class }}">{{ ucfirst($team->type) }}</span>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-link text-secondary p-0 px-1" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button type="button" class="dropdown-item" wire:click="editTeam({{ $team->id }})"><i class="bi bi-pencil me-2"></i>Edit</button></li>
                            <li><button type="button" class="dropdown-item text-danger" wire:click="deleteTeam({{ $team->id }})" wire:confirm="Delete {{ $team->name }} and its whole roster?"><i class="bi bi-trash me-2"></i>Delete</button></li>
                        </ul>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="panel text-center text-secondary py-4">No teams yet. Add your first one.</div></div>
        @endforelse
    </div>

    @if ($selectedTeam)
        <div class="panel">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <h6 class="panel-title mb-0">{{ $selectedTeam->name }} &mdash; Roster</h6>
                <div class="d-flex gap-2">
                    <div class="input-group input-group-sm" style="max-width:220px;">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input class="form-control" wire:model.live.debounce.400ms="playerSearch" placeholder="Search player...">
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-pitch rounded-3 text-nowrap" wire:click="createPlayer"><i class="bi bi-person-plus me-1"></i>Add Player</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-modern">
                    <thead><tr><th>#</th><th>Player</th><th>Position</th><th>Age</th><th>Nationality</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($players as $player)
                            <tr wire:key="player-{{ $player->id }}">
                                <td class="font-mono">{{ $player->jersey_number }}</td>
                                <td><div class="d-flex align-items-center gap-2"><img class="row-avatar" src="{{ $player->avatar_url ?? 'https://ui-avatars.com/api/?name=' . urlencode($player->name) }}">{{ $player->name }}</div></td>
                                <td>{{ $player->position }}</td>
                                <td>{{ $player->age }}</td>
                                <td>{{ $player->nationality }}</td>
                                <td><span class="badge {{ $player->fitness_badge_class }}">{{ ucfirst($player->fitness_status) }}</span></td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <button type="button" class="btn btn-sm btn-outline-pitch" title="Edit" wire:click="editPlayer({{ $player->id }})"><i class="bi bi-pencil"></i></button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" title="Remove" wire:click="deletePlayer({{ $player->id }})" wire:confirm="Remove {{ $player->name }} from the roster?"><i class="bi bi-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-secondary py-4">No players on this roster yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="modal fade" id="teamModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form wire:submit="saveTeam">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">{{ $editingTeamId ? 'Edit team' : 'Add a team' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Team name</label>
                            <input class="form-control @error('team_name') is-invalid @enderror" wire:model="team_name" placeholder="e.g. Tamale Youth FC">
                            @error('team_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Category</label>
                                <input class="form-control @error('team_category') is-invalid @enderror" wire:model="team_category" list="teamCategories" placeholder="e.g. Ghana Premier League">
                                <datalist id="teamCategories">
                                    <option value="Ghana Premier League">
                                    <option value="Division One League">
                                    <option value="Youth Academy">
                                    <option value="Regional Athletics">
                                </datalist>
                                @error('team_category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Type</label>
                                <select class="form-select" wire:model="team_type">
                                    <option value="resident">Resident</option>
                                    <option value="affiliate">Affiliate</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">{{ $editingTeamId ? 'Save changes' : 'Add Team' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="playerModal" tabindex="-1" wire:ignore.self>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4">
                <form wire:submit="savePlayer">
                    <div class="modal-header border-0"><h5 class="modal-title fw-bold">{{ $editingPlayerId ? 'Edit player' : 'Add player' }}{{ $selectedTeam ? ' — ' . $selectedTeam->name : '' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-3">
                                <label class="form-label small fw-semibold">No.</label>
                                <input type="number" min="0" class="form-control @error('player_jersey_number') is-invalid @enderror" wire:model="player_jersey_number">
                                @error('player_jersey_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-9">
                                <label class="form-label small fw-semibold">Full name</label>
                                <input class="form-control @error('player_name') is-invalid @enderror" wire:model="player_name">
                                @error('player_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Position</label>
                                <input class="form-control @error('player_position') is-invalid @enderror" wire:model="player_position" list="playerPositions" placeholder="e.g. Midfielder">
                                <datalist id="playerPositions">
                                    <option value="Goalkeeper"><option value="Defender"><option value="Midfielder"><option value="Forward"><option value="Sprinter"><option value="Middle distance">
                                </datalist>
                                @error('player_position') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Age</label>
                                <input type="number" min="5" max="99" class="form-control @error('player_age') is-invalid @enderror" wire:model="player_age">
                                @error('player_age') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nationality</label>
                                <input class="form-control @error('player_nationality') is-invalid @enderror" wire:model="player_nationality">
                                @error('player_nationality') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Fitness</label>
                                <select class="form-select" wire:model="player_fitness_status">
                                    <option value="fit">Fit</option>
                                    <option value="injured">Injured</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-pitch rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-flood rounded-3" wire:loading.attr="disabled">{{ $editingPlayerId ? 'Save changes' : 'Add Player' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
