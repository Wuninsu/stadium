<?php

namespace Tests\Feature;

use App\Livewire\Admin\SettingsPage;
use App\Livewire\Public\HomePage;
use App\Models\HomepageSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HomepageSlidesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_replace_a_homepage_photo_and_update_its_attribution(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        Storage::fake('homepage');
        $slide = HomepageSlide::firstOrFail();
        $previousUpload = 'uploads/previous-photo.jpg';
        Storage::disk('homepage')->put($previousUpload, 'old photo');
        $slide->update(['image_path' => $previousUpload]);

        Livewire::test(SettingsPage::class)
            ->call('openHomepageSlideEditor', $slide->id)
            ->set('slideImage', UploadedFile::fake()->image('community-track.png'))
            ->set('slideCaption', 'Community athletics festival')
            ->set('slideAltText', 'Runners compete on the stadium track')
            ->set('slideCreditName', 'Stadium Office')
            ->set('slideCreditUrl', 'https://stadium.example.org/photos/community-track')
            ->set('slideLicenseName', 'Stadium media license')
            ->set('slideLicenseUrl', 'https://stadium.example.org/media-license')
            ->call('saveHomepageSlide')
            ->assertHasNoErrors()
            ->assertSet('gallerySaved', true);

        $slide->refresh();

        $this->assertSame('Community athletics festival', $slide->caption);
        $this->assertSame('Runners compete on the stadium track', $slide->alt_text);
        $this->assertSame('Stadium Office', $slide->credit_name);
        $this->assertSame('Stadium media license', $slide->license_name);
        $this->assertStringStartsWith('uploads/', $slide->image_path);
        Storage::disk('homepage')->assertExists($slide->image_path);
        Storage::disk('homepage')->assertMissing($previousUpload);

        Livewire::test(HomePage::class)
            ->assertSeeHtml('data-caption="Community athletics festival"')
            ->assertSeeHtml('alt="Runners compete on the stadium track"')
            ->assertSeeHtml('Photo by Stadium Office');
    }

    public function test_homepage_photo_uploads_and_attribution_urls_are_validated(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'access_level' => 'full',
        ]));

        $slide = HomepageSlide::firstOrFail();
        $originalImagePath = $slide->image_path;

        Livewire::test(SettingsPage::class)
            ->call('openHomepageSlideEditor', $slide->id)
            ->set('slideImage', UploadedFile::fake()->create('notes.txt', 10, 'text/plain'))
            ->set('slideCreditUrl', 'javascript:alert(1)')
            ->call('saveHomepageSlide')
            ->assertHasErrors(['slideImage', 'slideCreditUrl']);

        $this->assertSame($originalImagePath, $slide->fresh()->image_path);
    }
}
