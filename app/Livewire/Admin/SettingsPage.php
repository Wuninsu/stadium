<?php

namespace App\Livewire\Admin;

use App\Models\HomepageSlide;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Validate;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class SettingsPage extends AdminPage
{
    use WithFileUploads;

    public string $activeTab = 'profile';

    public ?int $editingHomepageSlideId = null;

    public ?TemporaryUploadedFile $slideImage = null;

    public string $slideCaption = '';

    public string $slideAltText = '';

    public string $slideCreditName = '';

    public string $slideCreditUrl = '';

    public string $slideLicenseName = '';

    public string $slideLicenseUrl = '';

    public bool $gallerySaved = false;

    #[Validate('required|string|max:150')]
    public string $name = '';

    #[Validate('required|email')]
    public string $email = '';

    #[Validate('nullable|string|max:30')]
    public string $phone = '';

    public bool $new_booking_requests = true;

    public bool $maintenance_reminders = true;

    public bool $weekly_summary = false;

    public bool $saved = false;

    public function mount()
    {
        $user = auth()->user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';

        $prefs = NotificationPreference::firstOrCreate(
            ['user_id' => $user->id],
            [
                'new_booking_requests' => true,
                'maintenance_reminders' => true,
                'weekly_summary' => false,
            ]
        );
        $this->new_booking_requests = $prefs->new_booking_requests;
        $this->maintenance_reminders = $prefs->maintenance_reminders;
        $this->weekly_summary = $prefs->weekly_summary;
    }

    public function setTab(string $tab)
    {
        $this->activeTab = $tab;
    }

    public function openHomepageSlideEditor(int $slideId): void
    {
        $slide = HomepageSlide::findOrFail($slideId);

        $this->resetValidation();
        $this->editingHomepageSlideId = $slide->id;
        $this->slideImage = null;
        $this->slideCaption = $slide->caption;
        $this->slideAltText = $slide->alt_text;
        $this->slideCreditName = $slide->credit_name;
        $this->slideCreditUrl = $slide->credit_url;
        $this->slideLicenseName = $slide->license_name;
        $this->slideLicenseUrl = $slide->license_url;
        $this->gallerySaved = false;

        $this->dispatch('show-modal', id: 'homepageSlideModal');
    }

    public function saveHomepageSlide(): void
    {
        $validated = $this->validate([
            'slideCaption' => 'required|string|max:100',
            'slideAltText' => 'required|string|max:255',
            'slideCreditName' => 'required|string|max:120',
            'slideCreditUrl' => ['required', 'url', 'regex:/\Ahttps?:\/\/\S+\z/i', 'max:2048'],
            'slideLicenseName' => 'required|string|max:120',
            'slideLicenseUrl' => ['required', 'url', 'regex:/\Ahttps?:\/\/\S+\z/i', 'max:2048'],
            'slideImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $slide = HomepageSlide::findOrFail($this->editingHomepageSlideId);
        $oldImagePath = $slide->image_path;
        $newImagePath = null;

        if ($this->slideImage !== null) {
            $newImagePath = $this->slideImage->storePublicly('uploads', 'homepage');
            if (! is_string($newImagePath)) {
                throw new \RuntimeException('The uploaded homepage photo could not be saved.');
            }
        }

        DB::transaction(function () use ($slide, $validated, $newImagePath): void {
            $slide->update([
                'caption' => $validated['slideCaption'],
                'alt_text' => $validated['slideAltText'],
                'image_path' => $newImagePath ?? $slide->image_path,
                'credit_name' => $validated['slideCreditName'],
                'credit_url' => $validated['slideCreditUrl'],
                'license_name' => $validated['slideLicenseName'],
                'license_url' => $validated['slideLicenseUrl'],
            ]);
        });

        if ($newImagePath !== null && str_starts_with($oldImagePath, 'uploads/')) {
            if (! Storage::disk('homepage')->delete($oldImagePath)) {
                throw new \RuntimeException('The new homepage photo was saved, but the previous uploaded photo could not be removed.');
            }
        }

        $this->slideImage = null;
        $this->gallerySaved = true;
        $this->dispatch('hide-modal', id: 'homepageSlideModal');
    }

    public function saveProfile()
    {
        $this->validate();
        $this->validate(['email' => Rule::unique('users', 'email')->ignore(auth()->id())]);

        auth()->user()->update([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
        ]);

        $this->saved = true;
    }

    public function setAccessLevel(int $userId, string $level)
    {
        // Only full-access admins may change roles, and never their own.
        if (auth()->user()->access_level !== 'full' || $userId === auth()->id()) {
            return;
        }

        if (in_array($level, ['full', 'bookings_only', 'facilities_only'], true)) {
            User::whereKey($userId)->whereNotNull('access_level')->update(['access_level' => $level]);
        }
    }

    public function updated($property)
    {
        if (in_array($property, ['name', 'email', 'phone'])) {
            $this->saved = false;
        }

        if (in_array($property, ['new_booking_requests', 'maintenance_reminders', 'weekly_summary'])) {
            NotificationPreference::updateOrCreate(['user_id' => auth()->id()], [
                'new_booking_requests' => $this->new_booking_requests,
                'maintenance_reminders' => $this->maintenance_reminders,
                'weekly_summary' => $this->weekly_summary,
            ]);
        }
    }

    public function render()
    {
        return view('livewire.admin.settings-page', [
            'adminUsers' => User::whereNotNull('access_level')->orderBy('name')->get(),
            'homepageSlides' => HomepageSlide::orderBy('position')->get(),
            'editingHomepageSlide' => $this->editingHomepageSlideId
                ? HomepageSlide::find($this->editingHomepageSlideId)
                : null,
        ])->layout('layouts.app', [
            'title' => 'Settings',
            'searchPlaceholder' => 'Search settings…',
        ]);
    }
}
