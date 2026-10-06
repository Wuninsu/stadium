<?php

namespace App\Livewire\Admin;

use App\Models\Player;
use App\Models\Team;
use Livewire\Component;

class TeamsPage extends Component
{
    public ?int $selectedTeamId = null;

    public string $playerSearch = '';

    public ?int $editingTeamId = null;

    public string $team_name = '';

    public string $team_category = '';

    public string $team_type = 'resident';

    public ?int $editingPlayerId = null;

    public $player_jersey_number = '';

    public string $player_name = '';

    public string $player_position = '';

    public $player_age = '';

    public string $player_nationality = 'Ghana';

    public string $player_fitness_status = 'fit';

    public function selectTeam(int $teamId)
    {
        $this->selectedTeamId = $teamId;
        $this->playerSearch = '';
    }

    public function createTeam()
    {
        $this->resetTeamForm();
        $this->dispatch('show-modal', id: 'teamModal');
    }

    public function editTeam(int $teamId)
    {
        $team = Team::findOrFail($teamId);

        $this->resetValidation();
        $this->editingTeamId = $team->id;
        $this->team_name = $team->name;
        $this->team_category = $team->category;
        $this->team_type = $team->type;

        $this->dispatch('show-modal', id: 'teamModal');
    }

    public function saveTeam()
    {
        $this->validate([
            'team_name' => 'required|string|max:150',
            'team_category' => 'required|string|max:100',
            'team_type' => 'required|in:resident,affiliate',
        ], [], [
            'team_name' => 'team name',
            'team_category' => 'category',
            'team_type' => 'type',
        ]);

        $data = [
            'name' => $this->team_name,
            'category' => $this->team_category,
            'type' => $this->team_type,
        ];
        $logoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($this->team_name) . '&background=0B6E4F&color=fff&bold=true&size=64';

        if ($this->editingTeamId) {
            $team = Team::findOrFail($this->editingTeamId);
            $team->update($team->name === $this->team_name ? $data : $data + ['logo_url' => $logoUrl]);
        } else {
            $this->selectedTeamId = Team::create($data + ['logo_url' => $logoUrl])->id;
        }

        $this->resetTeamForm();
        $this->dispatch('hide-modal', id: 'teamModal');
    }

    public function deleteTeam(int $teamId)
    {
        Team::whereKey($teamId)->delete();

        if ($this->selectedTeamId === $teamId) {
            $this->selectedTeamId = null;
        }
    }

    public function createPlayer()
    {
        $this->resetPlayerForm();
        $this->dispatch('show-modal', id: 'playerModal');
    }

    public function editPlayer(int $playerId)
    {
        $player = Player::findOrFail($playerId);

        $this->resetValidation();
        $this->editingPlayerId = $player->id;
        $this->player_jersey_number = $player->jersey_number;
        $this->player_name = $player->name;
        $this->player_position = $player->position;
        $this->player_age = $player->age;
        $this->player_nationality = $player->nationality;
        $this->player_fitness_status = $player->fitness_status;

        $this->dispatch('show-modal', id: 'playerModal');
    }

    public function savePlayer()
    {
        $team = $this->currentTeam();

        if (! $team) {
            return;
        }

        $this->validate([
            'player_jersey_number' => 'required|integer|min:0|max:999',
            'player_name' => 'required|string|max:150',
            'player_position' => 'required|string|max:50',
            'player_age' => 'required|integer|min:5|max:99',
            'player_nationality' => 'required|string|max:80',
            'player_fitness_status' => 'required|in:fit,injured',
        ], [], [
            'player_jersey_number' => 'number',
            'player_name' => 'name',
            'player_position' => 'position',
            'player_age' => 'age',
            'player_nationality' => 'nationality',
        ]);

        $data = [
            'jersey_number' => $this->player_jersey_number,
            'name' => $this->player_name,
            'position' => $this->player_position,
            'age' => $this->player_age,
            'nationality' => $this->player_nationality,
            'fitness_status' => $this->player_fitness_status,
        ];
        $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($this->player_name) . '&background=E3F3EC&color=0B6E4F';

        if ($this->editingPlayerId) {
            $player = $team->players()->whereKey($this->editingPlayerId)->firstOrFail();
            $player->update($player->name === $this->player_name ? $data : $data + ['avatar_url' => $avatarUrl]);
        } else {
            $team->players()->create($data + ['avatar_url' => $avatarUrl]);
        }

        $this->resetPlayerForm();
        $this->dispatch('hide-modal', id: 'playerModal');
    }

    public function deletePlayer(int $playerId)
    {
        Player::whereKey($playerId)->delete();
    }

    protected function currentTeam(): ?Team
    {
        return Team::find($this->selectedTeamId) ?? Team::orderBy('id')->first();
    }

    protected function resetTeamForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingTeamId', 'team_name', 'team_category', 'team_type']);
    }

    protected function resetPlayerForm(): void
    {
        $this->resetValidation();
        $this->reset(['editingPlayerId', 'player_jersey_number', 'player_name', 'player_position', 'player_age', 'player_nationality', 'player_fitness_status']);
    }

    public function render()
    {
        $teams = Team::withCount('players')->orderBy('id')->get();

        $selectedTeam = $teams->firstWhere('id', $this->selectedTeamId) ?? $teams->first();

        $players = $selectedTeam
            ? $selectedTeam->players()
                ->when($this->playerSearch, fn ($q) => $q->where('name', 'like', '%' . $this->playerSearch . '%'))
                ->orderBy('jersey_number')
                ->get()
            : collect();

        return view('livewire.admin.teams-page', [
            'teams' => $teams,
            'selectedTeam' => $selectedTeam,
            'players' => $players,
        ])->layout('layouts.app', [
            'title' => 'Teams & Players',
            'searchPlaceholder' => 'Search teams, players…',
        ]);
    }
}
