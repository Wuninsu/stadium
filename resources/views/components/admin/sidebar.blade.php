@php
    $pendingBookings = \Illuminate\Support\Facades\Schema::hasTable('bookings')
        ? \App\Models\Booking::where('status', 'pending')->count()
        : 0;

    $navSections = [
        'MAIN' => [
            ['route' => 'admin', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
            ['route' => 'admin.bookings', 'icon' => 'bi-calendar-check', 'label' => 'Bookings', 'badge' => $pendingBookings],
            ['route' => 'admin.events', 'icon' => 'bi-flag', 'label' => 'Events & Fixtures'],
        ],
        'TICKETING' => [
            ['route' => 'admin.tickets.manage', 'icon' => 'bi-ticket-perforated', 'label' => 'Manage Tickets'],
            ['route' => 'admin.tickets.track', 'icon' => 'bi-graph-up-arrow', 'label' => 'Track Sales'],
            ['route' => 'admin.tickets.verify', 'icon' => 'bi-qr-code-scan', 'label' => 'Verify Tickets'],
        ],
        'FACILITIES' => [
            ['route' => 'admin.facilities', 'icon' => 'bi-building', 'label' => 'Facilities'],
            ['route' => 'admin.teams', 'icon' => 'bi-people', 'label' => 'Teams & Players'],
            ['route' => 'admin.staff', 'icon' => 'bi-person-badge', 'label' => 'Staff & Roster'],
        ],
        'INSIGHTS' => [
            ['route' => 'admin.reports', 'icon' => 'bi-bar-chart-line', 'label' => 'Reports & Analytics'],
            ['route' => 'admin.settings', 'icon' => 'bi-gear', 'label' => 'Settings'],
        ],
    ];

    $user = auth()->user();
    $allowedRoutes = match (true) {
        $user?->role !== 'customer' && $user?->access_level === 'full' => [
            'admin',
            'admin.bookings',
            'admin.events',
            'admin.facilities',
            'admin.teams',
            'admin.staff',
            'admin.reports',
            'admin.settings',
            'admin.tickets.manage',
            'admin.tickets.track',
            'admin.tickets.verify',
        ],
        $user?->role !== 'customer' && $user?->access_level === 'bookings_only' => [
            'admin.bookings',
            'admin.tickets.manage',
            'admin.tickets.verify',
        ],
        $user?->role !== 'customer' && $user?->access_level === 'facilities_only' => ['admin.facilities'],
        default => [],
    };
    foreach ($navSections as $section => $items) {
        $navSections[$section] = array_values(array_filter(
            $items,
            fn (array $item) => in_array($item['route'], $allowedRoutes, true)
        ));
        if ($navSections[$section] === []) {
            unset($navSections[$section]);
        }
    }

    $displayName = $user->name ?? 'Yakubu Alhassan';
    $displayRole = $user?->role ? $user->role_label : 'Facilities Manager';
    $avatarUrl = 'https://ui-avatars.com/api/?name=' . urlencode($displayName) . '&background=FFC72C&color=063D2C&bold=true';
@endphp
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="mark">AM</div>
        <span class="txt">Aliu Mahama <span style="color:var(--flood-400)">Admin</span></span>
    </div>
    <nav class="sidebar-nav">
        @foreach ($navSections as $section => $items)
            <div class="nav-section-title">{{ $section }}</div>
            @foreach ($items as $item)
                <a href="{{ route($item['route']) }}" class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    <span class="nav-label">{{ $item['label'] }}</span>
                    @if (!empty($item['badge']))
                        <span class="badge badge-count rounded-pill">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="sidebar-user">
        <img src="{{ $avatarUrl }}" alt="">
        <div class="meta">
            <div class="name">{{ $displayName }}</div>
            <div class="role">{{ $displayRole }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <button type="submit" class="sidebar-logout" title="Log out" aria-label="Log out">
                <i class="bi bi-box-arrow-right"></i>
            </button>
        </form>
    </div>
</aside>
