@extends('layouts.app')

@section('title', 'Dashboard - ' . config('app.name'))

@section('content')
<div class="topbar">
    <div>
        <h1>Selamat datang, {{ $displayName }}</h1>
        <p>Gunakan menu sesuai hak akses akun Anda.</p>
    </div>
</div>

<div class="dashboard-menu-groups">
    @forelse ($menuGroups as $group)
        <section class="account-management-card">
            <h2>{{ $group['label'] }}</h2>
            <div class="dashboard-menu-links">
                @foreach ($group['menus'] as $menu)
                    @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                        <a href="{{ route($menu['route']) }}" class="dashboard-menu-card">
                            <strong>{{ $menu['label'] }}</strong>
                            <span>{{ $menu['description'] }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
    @empty
        <section class="account-management-card">
            <p>Akun ini belum diberi akses menu. Hubungi pengelola akun.</p>
        </section>
    @endforelse
</div>
@endsection
