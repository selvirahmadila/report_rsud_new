<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
<div class="layout role-layout">
    <header class="mobile-header">
        <button type="button" class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>
        <div class="mobile-title">
            <img class="mobile-brand-logo" src="{{ asset('images/logo_rsud.png') }}" alt="">
            <span><strong>{{ config('app.name') }}</strong><small>RSUD Pasaman Barat</small></span>
        </div>
    </header>

    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="sidebar" id="sidebar">
        <div class="logo">
            <img class="sidebar-brand-logo" src="{{ asset('images/logo_rsud.png') }}" alt="Logo RSUD Pasaman Barat">
            <h2>{{ config('app.name') }}</h2>
            <p>RSUD Pasaman Barat</p>
        </div>

        <ul class="menu">
            <li><a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a></li>
            @foreach (config('permissions') as $groupKey => $group)
                @if ($groupKey === 'master')
                    @continue
                @endif
                @php($visibleMenus = collect($group['menus'])->filter(fn ($menu, $permission) => auth()->user()?->hasPermission($permission)))
                @if ($visibleMenus->isNotEmpty())
                    <li class="menu-section">{{ $group['label'] }}</li>
                    @foreach ($visibleMenus as $menu)
                        @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                            <li>
                                <a href="{{ route($menu['route']) }}" class="{{ request()->routeIs($menu['route']) || request()->routeIs($menu['route'] . '.*') ? 'active' : '' }}">
                                    {{ $menu['label'] }}
                                </a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if (auth()->user()?->is_super_user)
                @php($masterMenus = collect(config('permissions.master.menus'))->except('master.barang.lihat')->filter(fn ($menu, $permission) => auth()->user()->hasPermission($permission)))
                @if ($masterMenus->isNotEmpty())
                    <li class="master-menu-container">
                        <button type="button" class="master-menu-toggle" id="masterMenuToggle" aria-expanded="false" aria-controls="masterMenuPanel">
                            <svg class="master-menu-icon" viewBox="0 0 20 20" aria-hidden="true"><rect x="3" y="3" width="5" height="5" rx="1"/><rect x="12" y="3" width="5" height="5" rx="1"/><rect x="3" y="12" width="5" height="5" rx="1"/><rect x="12" y="12" width="5" height="5" rx="1"/></svg>
                            <span class="master-menu-label">Menu Master</span>
                            <svg class="master-menu-chevron" viewBox="0 0 20 20" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg>
                        </button>
                        <nav class="master-menu-panel" id="masterMenuPanel" aria-label="Menu Master" hidden>
                            @foreach ($masterMenus as $menu)
                                @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                                    <a href="{{ route($menu['route']) }}" class="{{ request()->routeIs($menu['route'], $menu['route'] . '.*') ? 'active' : '' }}">{{ $menu['label'] }}</a>
                                @endif
                            @endforeach
                        </nav>
                    </li>
                @endif
            @endif
        </ul>

        <form action="{{ route('logout') }}" method="POST" class="logout-form">
            @csrf
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </aside>

    <main class="content">
        <div class="app-utility-bar">
            <a href="{{ route('profile') }}" class="app-profile-link {{ request()->routeIs('profile', 'user.profile', 'admin.profile') ? 'active' : '' }}" aria-label="Profil {{ auth()->user()->name ?? 'Pengguna' }}">
                <span class="app-profile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                <span class="app-profile-label"><strong>Profil</strong><small>{{ auth()->user()->name ?? 'Pengguna' }}</small></span>
            </a>
        </div>
        @unless (request()->routeIs('dashboard'))
            <a href="{{ route('dashboard') }}" class="page-back-button" aria-label="Kembali ke dashboard" onclick="if (document.referrer && document.referrer.split('/').slice(0, 3).join('/') === window.location.origin) { window.history.back(); return false; }">
                <span aria-hidden="true">←</span><span class="back-label">Kembali</span>
            </a>
        @endunless
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>

@stack('scripts')
<script>
    const menuToggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    menuToggle?.addEventListener('click', function () {
        sidebar?.classList.toggle('show');
        sidebarOverlay?.classList.toggle('show');
    });

    sidebarOverlay?.addEventListener('click', function () {
        sidebar?.classList.remove('show');
        sidebarOverlay.classList.remove('show');
    });

    const masterMenuToggle = document.getElementById('masterMenuToggle');
    const masterMenuPanel = document.getElementById('masterMenuPanel');
    masterMenuToggle?.addEventListener('click', function () {
        const isOpen = masterMenuToggle.getAttribute('aria-expanded') === 'true';
        masterMenuToggle.setAttribute('aria-expanded', String(!isOpen));
        masterMenuPanel.hidden = isOpen;
    });
    document.addEventListener('click', function (event) {
        if (masterMenuToggle && masterMenuPanel && !event.target.closest('.master-menu-container')) {
            masterMenuToggle.setAttribute('aria-expanded', 'false');
            masterMenuPanel.hidden = true;
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && masterMenuToggle && masterMenuPanel) {
            masterMenuToggle.setAttribute('aria-expanded', 'false');
            masterMenuPanel.hidden = true;
            masterMenuToggle.focus();
        }
    });
</script>
</body>
</html>
