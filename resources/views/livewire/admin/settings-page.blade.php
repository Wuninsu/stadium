<div>
    <div class="page-header">
        <div class="crumb mb-1">Admin / Settings</div>
        <h3 class="fw-bold mb-0">Settings</h3>
        <p class="text-secondary mb-0 small">Manage your profile, notifications and system preferences.</p>
    </div>

    <div class="row g-3">
        <div class="col-lg-3">
            <div class="panel">
                <div class="nav flex-column nav-pills-soft gap-1">
                    <button type="button" wire:click="setTab('profile')" class="nav-link text-start {{ $activeTab === 'profile' ? 'active' : '' }}"><i class="bi bi-person me-2"></i>Profile</button>
                    <button type="button" wire:click="setTab('notifications')" class="nav-link text-start {{ $activeTab === 'notifications' ? 'active' : '' }}"><i class="bi bi-bell me-2"></i>Notifications</button>
                    <button type="button" wire:click="setTab('gallery')" class="nav-link text-start {{ $activeTab === 'gallery' ? 'active' : '' }}"><i class="bi bi-images me-2"></i>Homepage gallery</button>
                    <button type="button" class="nav-link text-start d-flex align-items-center" disabled title="Security settings are not available yet"><i class="bi bi-shield-lock me-2"></i>Security<span class="small text-secondary ms-auto">Unavailable</span></button>
                    <button type="button" class="nav-link text-start d-flex align-items-center" disabled title="Facility defaults are not available yet"><i class="bi bi-building me-2"></i>Facility defaults<span class="small text-secondary ms-auto">Unavailable</span></button>
                    <button type="button" wire:click="setTab('roles')" class="nav-link text-start {{ $activeTab === 'roles' ? 'active' : '' }}"><i class="bi bi-people me-2"></i>User roles</button>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            @if ($activeTab === 'profile')
                <div class="panel mb-3">
                    <h6 class="panel-title mb-3">Profile information</h6>
                    <div class="d-flex align-items-center gap-3 mb-4">
                        <img src="https://ui-avatars.com/api/?name={{ urlencode($name) }}&background=FFC72C&color=063D2C&bold=true&size=72" class="rounded-3">
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-pitch rounded-3 me-2" disabled title="Profile photo management is not available yet">Upload photo</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" disabled title="Profile photo management is not available yet">Remove</button>
                            <p class="small text-secondary mt-2 mb-0">Profile photo management is not available yet.</p>
                        </div>
                    </div>
                    <form wire:submit="saveProfile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Full name</label>
                                <input class="form-control @error('name') is-invalid @enderror" wire:model="name">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Role</label>
                                <input class="form-control" value="{{ auth()->user()->role_label }}" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Email</label>
                                <input class="form-control @error('email') is-invalid @enderror" wire:model="email">
                                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Phone</label>
                                <input class="form-control" wire:model="phone">
                            </div>
                        </div>
                        <div class="mt-4 d-flex align-items-center gap-3">
                            <button type="submit" class="btn btn-pitch rounded-3 px-4" wire:loading.attr="disabled">Save Changes</button>
                            @if ($saved) <span class="small text-pitch fw-semibold">Saved.</span> @endif
                        </div>
                    </form>
                </div>
            @endif

            @if ($activeTab === 'notifications')
                <div class="panel mb-3">
                    <h6 class="panel-title mb-3">Notification preferences</h6>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div><div class="fw-semibold small">New booking requests</div><div class="text-secondary small">Get notified when a new reservation is submitted</div></div>
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" wire:model.live="new_booking_requests" style="width:2.5em;height:1.3em;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div><div class="fw-semibold small">Maintenance reminders</div><div class="text-secondary small">Scheduled upkeep and inspection alerts</div></div>
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" wire:model.live="maintenance_reminders" style="width:2.5em;height:1.3em;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <div><div class="fw-semibold small">Weekly summary report</div><div class="text-secondary small">Emailed every Monday at 8:00 AM</div></div>
                        <div class="form-check form-switch"><input class="form-check-input" type="checkbox" wire:model.live="weekly_summary" style="width:2.5em;height:1.3em;"></div>
                    </div>
                </div>
            @endif

            @if ($activeTab === 'gallery')
                <div class="panel mb-3">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h6 class="panel-title mb-1">Homepage photo gallery</h6>
                            <p class="small text-secondary mb-0">Replace photos and update their captions, accessibility text and required credits.</p>
                        </div>
                        <span class="badge badge-soft-green">{{ $homepageSlides->count() }} photos</span>
                    </div>
                    @if ($gallerySaved)
                        <div class="alert alert-success py-2" role="status">Homepage photo updated.</div>
                    @endif
                    <div class="row g-3">
                        @foreach ($homepageSlides as $slide)
                            <div class="col-md-6 col-xl-4">
                                <article class="card h-100 border-0 shadow-sm overflow-hidden">
                                    <img src="{{ $slide->image_url }}" alt="{{ $slide->alt_text }}" class="w-100" style="height: 150px; object-fit: cover;">
                                    <div class="card-body d-flex flex-column">
                                        <h6 class="fw-semibold mb-1">{{ $slide->caption }}</h6>
                                        <p class="small text-secondary mb-3">Photo by {{ $slide->credit_name }} · {{ $slide->license_name }}</p>
                                        <button type="button" class="btn btn-sm btn-outline-pitch rounded-3 mt-auto align-self-start" aria-label="Edit {{ $slide->caption }}" wire:click="openHomepageSlideEditor({{ $slide->id }})">
                                            <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit photo
                                        </button>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($activeTab === 'roles')
                <div class="panel">
                    <h6 class="panel-title mb-3">User roles &amp; permissions</h6>
                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead><tr><th>User</th><th>Role</th><th>Access level</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($adminUsers as $user)
                                    <tr>
                                        <td><div class="d-flex align-items-center gap-2"><img class="row-avatar" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=0B6E4F&color=fff">{{ $user->name }}</div></td>
                                        <td>{{ $user->role_label }}</td>
                                        <td><span class="badge {{ $user->access_level_badge_class }}">{{ $user->access_level_label }}</span></td>
                                        <td class="text-end">
                                            @if (auth()->user()->access_level === 'full' && $user->id !== auth()->id())
                                                <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}'><i class="bi bi-three-dots"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        @foreach (['full' => 'Full access', 'bookings_only' => 'Bookings only', 'facilities_only' => 'Facilities only'] as $level => $label)
                                                            @if ($user->access_level !== $level)
                                                                <li><button type="button" class="dropdown-item" wire:click="setAccessLevel({{ $user->id }}, '{{ $level }}')">Set to {{ $label }}</button></li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div wire:ignore.self class="modal fade" id="homepageSlideModal" tabindex="-1" aria-labelledby="homepageSlideModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form class="modal-content border-0 rounded-4 shadow" wire:submit="saveHomepageSlide">
                    <div class="modal-header border-0 pb-0">
                        <div>
                            <h5 class="modal-title fw-bold" id="homepageSlideModalTitle">Edit homepage photo</h5>
                            <p class="small text-secondary mb-0">Keep the photo credit and license accurate when replacing an image.</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    @if ($editingHomepageSlide)
                        <div class="modal-body">
                            @if ($slideImage && $slideImage->isPreviewable())
                                <img src="{{ $slideImage->temporaryUrl() }}" alt="{{ $slideAltText }}" class="w-100 rounded-3 mb-3" style="height: 220px; object-fit: cover;">
                            @else
                                <img src="{{ $editingHomepageSlide->image_url }}" alt="{{ $slideAltText }}" class="w-100 rounded-3 mb-3" style="height: 220px; object-fit: cover;">
                            @endif
                            <div class="mb-3">
                                <label for="homepageSlideImage" class="form-label small fw-semibold">Replace photo (optional)</label>
                                <input id="homepageSlideImage" type="file" accept="image/jpeg,image/png,image/webp" class="form-control @error('slideImage') is-invalid @enderror" wire:model="slideImage">
                                <div class="form-text">JPG, PNG or WebP, up to 5 MB.</div>
                                @error('slideImage') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="homepageSlideCaption" class="form-label small fw-semibold">Photo caption</label>
                                    <input id="homepageSlideCaption" class="form-control @error('slideCaption') is-invalid @enderror" wire:model="slideCaption" maxlength="100">
                                    @error('slideCaption') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="homepageSlideAltText" class="form-label small fw-semibold">Alternative text</label>
                                    <input id="homepageSlideAltText" class="form-control @error('slideAltText') is-invalid @enderror" wire:model="slideAltText" maxlength="255">
                                    @error('slideAltText') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="homepageSlideCreditName" class="form-label small fw-semibold">Photographer / credit</label>
                                    <input id="homepageSlideCreditName" class="form-control @error('slideCreditName') is-invalid @enderror" wire:model="slideCreditName" maxlength="120">
                                    @error('slideCreditName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="homepageSlideCreditUrl" class="form-label small fw-semibold">Photo source URL</label>
                                    <input id="homepageSlideCreditUrl" type="url" class="form-control @error('slideCreditUrl') is-invalid @enderror" wire:model="slideCreditUrl">
                                    @error('slideCreditUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="homepageSlideLicenseName" class="form-label small fw-semibold">License</label>
                                    <input id="homepageSlideLicenseName" class="form-control @error('slideLicenseName') is-invalid @enderror" wire:model="slideLicenseName" maxlength="120">
                                    @error('slideLicenseName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="homepageSlideLicenseUrl" class="form-label small fw-semibold">License URL</label>
                                    <input id="homepageSlideLicenseUrl" type="url" class="form-control @error('slideLicenseUrl') is-invalid @enderror" wire:model="slideLicenseUrl">
                                    @error('slideLicenseUrl') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 pt-0">
                            <button type="button" class="btn btn-light rounded-3" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-pitch rounded-3 px-4" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveHomepageSlide">Save photo</span>
                                <span wire:loading wire:target="saveHomepageSlide"><span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Saving…</span>
                            </button>
                        </div>
                    @endif
            </form>
        </div>
    </div>
</div>
