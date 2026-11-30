@php
    $user = auth()->user();
    $initials = collect(explode(' ', (string) $user?->name))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $unread = $user ? app(\App\Services\NotificationService::class)->unreadCount($user) : 0;

    $nav = [
        ['label' => 'Operations', 'items' => [
            ['route' => 'dashboard', 'match' => 'dashboard', 'text' => 'Dashboard', 'icon' => 'grid'],
            ['route' => 'shipments.index', 'match' => 'shipments.*', 'text' => 'Shipments', 'icon' => 'box'],
            ['route' => 'notifications.index', 'match' => 'notifications.*', 'text' => 'Notifications', 'icon' => 'bell', 'badge' => $unread],
        ]],
        ['label' => 'Developer', 'items' => [
            ['route' => 'api.docs', 'match' => 'api.docs', 'text' => 'REST API docs', 'icon' => 'code'],
        ]],
    ];

    if ($user?->isAdmin()) {
        $nav[] = ['label' => 'Administration', 'items' => [
            ['route' => 'admin.carriers.index', 'match' => 'admin.carriers.*', 'text' => 'Carriers', 'icon' => 'ship'],
            ['route' => 'admin.locations.index', 'match' => 'admin.locations.*', 'text' => 'Locations', 'icon' => 'pin'],
            ['route' => 'admin.lanes.index', 'match' => 'admin.lanes.*', 'text' => 'Lanes & delay rules', 'icon' => 'route'],
            ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'text' => 'User accounts', 'icon' => 'users'],
            ['route' => 'admin.audit.index', 'match' => 'admin.audit.*', 'text' => 'Audit trail', 'icon' => 'shield'],
        ]];
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#112240">
    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name', 'CargoTrace') }}</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23225BA0'/%3E%3Cpath d='M18 40h28l-4 8H22z' fill='%2328B2BE'/%3E%3Cpath d='M23 20h18l6 18H17z' fill='%23ffffff'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    @stack('head')
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" aria-label="Primary navigation">
            <a class="sidebar__brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="#062a33" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>
                    </svg>
                </span>
                <span>
                    <span class="sidebar__brand-name">CargoTrace</span><br>
                    <span class="sidebar__brand-sub">Global visibility</span>
                </span>
            </a>

            <nav class="sidebar__nav">
                @foreach ($nav as $group)
                    <div class="nav-group">
                        <div class="nav-group__label">{{ $group['label'] }}</div>
                        @foreach ($group['items'] as $item)
                            <a href="{{ route($item['route']) }}"
                               class="nav-link {{ request()->routeIs($item['match']) ? 'is-active' : '' }}">
                                @include('partials.icon', ['name' => $item['icon']])
                                <span>{{ $item['text'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="nav-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <div class="sidebar__foot">
                CargoTrace &middot; UAS Web Programming 2<br>
                One network: SEA, Europe, North America &amp; Australia.
            </div>
        </aside>

        <div class="sidebar-overlay" aria-hidden="true"></div>

        <div class="main">
            <header class="topbar">
                <button class="icon-btn" type="button" data-nav-toggle aria-label="Toggle navigation">
                    @include('partials.icon', ['name' => 'menu'])
                </button>

                <div>
                    <div class="topbar__title">@yield('page_title', 'Operations overview')</div>
                    <div class="topbar__crumb">@yield('breadcrumb', 'CargoTrace control tower')</div>
                </div>

                <div class="topbar__spacer"></div>

                <a class="icon-btn" href="{{ route('notifications.index') }}" aria-label="Notifications" title="Notifications">
                    @include('partials.icon', ['name' => 'bell'])
                    <span class="dot {{ $unread ? '' : 'hidden' }}" data-unread-count>{{ $unread > 99 ? '99+' : $unread }}</span>
                </a>

                <div class="userchip">
                    <span class="avatar" aria-hidden="true">{{ $initials ?: 'CT' }}</span>
                    <span class="userchip__meta">
                        <span class="userchip__name">{{ $user?->name }}</span><br>
                        <span class="userchip__role">{{ $user?->roleLabel() }}&nbsp;&middot;&nbsp;{{ $user?->company }}</span>
                    </span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-btn" type="submit" aria-label="Sign out" title="Sign out">
                        @include('partials.icon', ['name' => 'logout'])
                    </button>
                </form>
            </header>

            <main class="content">
                @if (session('success'))
                    <div class="alert alert--success" role="status">
                        @include('partials.icon', ['name' => 'check'])
                        <div>{{ session('success') }}</div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert--error" role="alert">
                        @include('partials.icon', ['name' => 'alert'])
                        <div>{{ session('error') }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert--error" role="alert">
                        @include('partials.icon', ['name' => 'alert'])
                        <div>
                            <strong>Please review the highlighted fields.</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>
