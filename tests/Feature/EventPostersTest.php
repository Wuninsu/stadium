<?php

namespace Tests\Feature;

use App\Livewire\Admin\EventsPage as AdminEventsPage;
use App\Livewire\Public\EventsPage as PublicEventsPage;
use App\Models\Event;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EventPostersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_and_replace_a_poster_shown_on_the_public_events_page(): void
    {
        Storage::fake('public');
        $event = $this->createEvent();
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Livewire::test(AdminEventsPage::class)
            ->call('openEventPosterEditor', $event->id)
            ->assertSee('Manage event poster')
            ->set('posterImage', UploadedFile::fake()->image('first-poster.png'))
            ->call('saveEventPoster')
            ->assertHasNoErrors();

        $firstPosterPath = $event->fresh()->poster_path;
        Storage::disk('public')->assertExists($firstPosterPath);

        Livewire::test(AdminEventsPage::class)
            ->call('openEventPosterEditor', $event->id)
            ->set('posterImage', UploadedFile::fake()->image('replacement-poster.png'))
            ->call('saveEventPoster')
            ->assertHasNoErrors();

        $posterPath = $event->fresh()->poster_path;
        $this->assertNotSame($firstPosterPath, $posterPath);
        Storage::disk('public')->assertMissing($firstPosterPath);
        Storage::disk('public')->assertExists($posterPath);

        Livewire::test(PublicEventsPage::class)
            ->assertSeeHtml('src="'.Storage::disk('public')->url($posterPath).'"')
            ->assertSeeHtml('alt="Poster for Poster Test Match"');
    }

    public function test_admin_can_remove_a_poster_and_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $event = $this->createEvent();
        $posterPath = UploadedFile::fake()->image('match-poster.png')->storePublicly('event-posters', 'public');
        $event->update(['poster_path' => $posterPath]);
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Livewire::test(AdminEventsPage::class)
            ->call('openEventPosterEditor', $event->id)
            ->set('posterImage', UploadedFile::fake()->create('details.txt', 10, 'text/plain'))
            ->call('saveEventPoster')
            ->assertHasErrors(['posterImage']);

        $this->assertSame($posterPath, $event->fresh()->poster_path);

        Livewire::test(AdminEventsPage::class)
            ->call('openEventPosterEditor', $event->id)
            ->call('removeEventPoster')
            ->assertHasNoErrors();

        $this->assertNull($event->fresh()->poster_path);
        Storage::disk('public')->assertMissing($posterPath);
        Livewire::test(PublicEventsPage::class)
            ->assertSeeHtml('Event poster for Poster Test Match');
    }

    public function test_deleting_an_event_removes_its_uploaded_poster(): void
    {
        Storage::fake('public');
        $event = $this->createEvent();
        $posterPath = UploadedFile::fake()->image('match-poster.png')->storePublicly('event-posters', 'public');
        $event->update(['poster_path' => $posterPath]);
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Livewire::test(AdminEventsPage::class)
            ->call('deleteEvent', $event->id);

        $this->assertModelMissing($event);
        Storage::disk('public')->assertMissing($posterPath);
    }

    private function createEvent(): Event
    {
        $facility = Facility::create([
            'name' => 'Poster Test Stadium',
            'slug' => 'poster-test-stadium',
            'type' => 'pitch',
            'description' => 'Facility for event poster tests.',
            'capacity' => 1000,
            'hourly_rate' => 100,
            'status' => 'operational',
        ]);

        return Event::create([
            'title' => 'Poster Test Match',
            'type' => 'league_fixture',
            'facility_id' => $facility->id,
            'date' => today()->addDays(3)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'capacity' => 1000,
            'status' => 'confirmed',
            'ticket_status' => 'open',
        ]);
    }
}
