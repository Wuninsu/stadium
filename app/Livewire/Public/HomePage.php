<?php

namespace App\Livewire\Public;

use App\Models\Event;
use App\Models\Facility;
use App\Models\HomepageSlide;
use Livewire\Component;

class HomePage extends Component
{
    public function render()
    {
        $pitchFacilities = Facility::where('type', 'pitch')->get(['status']);

        return view('livewire.public.home-page', [
            'facilities' => Facility::orderBy('id')->take(4)->get(),
            'homepageSlides' => HomepageSlide::orderBy('position')->get(),
            'upcomingEvents' => Event::with('facility')
                ->where('date', '>=', now()->toDateString())
                ->orderBy('date')
                ->take(3)
                ->get(),
            'seatingCapacity' => Facility::where('slug', 'main-pitch')->value('capacity'),
            'fixturesThisYear' => Event::whereYear('date', now()->year)->count(),
            'operationalPitches' => $pitchFacilities->where('status', 'operational')->count(),
            'totalPitches' => $pitchFacilities->count(),
        ])->layout('layouts.main', ['title' => 'Aliu Mahama Sports Stadium']);
    }
}
