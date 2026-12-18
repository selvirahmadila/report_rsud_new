@extends('layouts.app')

@section('title', 'Kelola Akun - ' . config('app.name'))

@section('content')
<div class="topbar topbar-actions">
    <div>
        <h1>Kelola Akun</h1>
        <p>Atur akun, pegawai, status aktif, dan hak akses menu.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn-submit">Tambah Akun</a>
</div>

<section class="account-management-card">
    <div class="account-summary">
        <div><span>Total akun</span><strong>{{ $totalAkun }}</strong></div>
        <div><span>Aktif</span><strong>{{ $activeCount }}</strong></div>
        <div><span>Nonaktif</span><strong>{{ $inactiveCount }}</strong></div>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="account-filter">
        <div class="search-box">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari username, nama, atau NIP">
        </div>
        <div class="role-box">
            <select name="status">
                <option value="">Semua status</option>
                <option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option>
                <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option>
            </select>
        </div>
        <button type="submit" class="btn-search">Cari</button>
        @if (($filters['search'] ?? null) || ($filters['status'] ?? null))
            <a href="{{ route('admin.users.index') }}" class="btn-reset">Reset</a>
        @endif
    </form>

    <div class="table-wrapper">
        <table class="account-table account-list-table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama / Pegawai</th>
                    <th>Ruangan</th>
                    <th>Hak akses</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($accounts as $account)
                    <tr>
                        <td>
                            <strong>{{ $account->username }}</strong>
                            @if ($account->is_super_user)
                                <span class="super-user-badge">User Top Level</span>
                            @endif
                        </td>
                        <td>
                            {{ $account->pegawai?->nama ?? $account->name }}
                            @if ($account->pegawai?->nip)
                                <small class="account-secondary">{{ $account->pegawai->nip }}</small>
                            @endif
                        </td>
                        <td>{{ $account->ruangan?->nama_ruangan ?? 'Belum ditetapkan' }}</td>
                        <td>{{ $account->is_super_user ? 'Semua menu' : $account->permissions->count() . ' menu' }}</td>
                        <td>
                            <span class="status-badge {{ $account->is_active ? '' : 'status-badge-inactive' }}">
                                {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="account-actions">
                                <a href="{{ route('admin.users.edit', $account->id) }}" class="btn-reset-password">Edit akun & akses</a>
                                <a href="{{ route('admin.users.password.edit', $account->id) }}" class="btn-reset-password">Reset password</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-table">Tidak ada akun yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $accounts])
</section>
@endsection
