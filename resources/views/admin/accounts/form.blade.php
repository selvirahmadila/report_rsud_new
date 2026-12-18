@extends('layouts.app')

@section('title', ($account ? 'Edit Akun' : 'Tambah Akun') . ' - ' . config('app.name'))

@section('content')
<div class="topbar">
    <div>
        <h1>{{ $account ? 'Edit Akun' : 'Tambah Akun' }}</h1>
        <p>Atur identitas, penempatan, status, dan hak akses menu.</p>
    </div>
</div>

<section class="account-management-card">
    <form action="{{ $account ? route('admin.users.update', $account->id) : route('admin.users.store') }}" method="POST">
        @csrf
        @if ($account) @method('PUT') @endif

        <div class="inventory-form-grid">
            <div class="form-group">
                <label for="pegawai_id">Pegawai</label>
                <select id="pegawai_id" name="pegawai_id">
                    <option value="">Akun tanpa tautan pegawai</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(old('pegawai_id', $account?->pegawai_id) == $employee->id)>
                            {{ $employee->nip }} — {{ $employee->nama }}
                        </option>
                    @endforeach
                </select>
                @error('pegawai_id')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input id="username" name="username" value="{{ old('username', $account?->username) }}" maxlength="100" required autocomplete="username">
                @error('username')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group">
                <label for="name">Nama akun</label>
                <input id="name" name="name" value="{{ old('name', $account?->name) }}" maxlength="255">
                <small class="muted-text">Nama mengikuti data pegawai jika akun ditautkan.</small>
                @error('name')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group">
                <label for="ruangan_id">Ruangan penempatan</label>
                <select id="ruangan_id" name="ruangan_id">
                    <option value="">Belum ditetapkan</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected(old('ruangan_id', $selectedRoomId ?? null) == $room->id)>{{ $room->nama_ruangan }}</option>
                    @endforeach
                </select>
                @error('ruangan_id')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            <div class="form-group">
                <label for="unit_id">Unit penempatan</label>
                <select id="unit_id" name="unit_id">
                    <option value="">Belum ditetapkan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected(old('unit_id', $account?->unit_id) == $unit->id)>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
                <small class="muted-text">Petugas hanya menerima order yang ditujukan ke unit penempatannya.</small>
                @error('unit_id')<small class="error-text">{{ $message }}</small>@enderror
            </div>
            @if (!$account)
                <div class="form-group">
                    <label for="password">Password awal</label>
                    <input id="password" name="password" type="password" minlength="8" required autocomplete="new-password">
                    @error('password')<small class="error-text">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
                </div>
            @else
                <div class="form-group">
                    <label for="password">Password baru (opsional)</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password">
                    @error('password')<small class="error-text">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Ulangi password baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password">
                </div>
            @endif
        </div>

        <label class="permission-active-toggle">
            <input type="checkbox" name="is_active" value="1" @checked($account?->is_active ?? true)>
            <span>Akun aktif</span>
        </label>
        @if ($account?->is_super_user)
            <p class="muted-text">User Top Level selalu aktif dan memiliki seluruh hak akses. Jika akses Top Level dicabut, pilihan status aktif dan menu di bawah dapat diatur.</p>
        @endif

        @if (auth()->user()?->is_super_user)
            <label class="permission-active-toggle">
                <input type="checkbox" name="is_super_user" value="1" @checked(old('is_super_user', $account?->is_super_user ?? false))>
                <span>Jadikan User Top Level</span>
            </label>
            <small class="muted-text">User Top Level dapat mengelola seluruh menu dan memberikan akses User Top Level kepada akun lain.</small>
            @error('is_super_user')<small class="error-text">{{ $message }}</small>@enderror
        @endif

        <div class="permission-checklist">
            <div class="permission-checklist-heading">
                <h2>Hak Akses Menu</h2>
                <p>Pilih menu yang boleh dibuka akun ini. Pemeriksaan izin juga berlaku pada route di backend.</p>
            </div>
            @foreach ($permissionGroups as $group)
                <fieldset class="permission-group">
                    <legend>{{ $group['label'] }}</legend>
                    <div class="permission-options">
                        @foreach ($group['menus'] as $permissionKey => $menu)
                            <label class="permission-option">
                                <input type="checkbox" name="permissions[]" value="{{ $permissionKey }}"
                                    @checked(in_array($permissionKey, old('permissions', $selectedPermissionKeys), true))
                                    >
                                <span><strong>{{ $menu['label'] }}</strong><small>{{ $menu['description'] }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            @error('permissions')<small class="error-text">{{ $message }}</small>@enderror
            @error('permissions.*')<small class="error-text">{{ $message }}</small>@enderror
        </div>

        <div class="form-actions">
            <a href="{{ route('admin.users.index') }}" class="btn-cancel">Batal</a>
            <button type="submit" class="btn-submit">{{ $account ? 'Simpan Perubahan' : 'Buat Akun' }}</button>
        </div>
    </form>
</section>

<script>
    const employeeSelect = document.getElementById('pegawai_id');
    const accountName = document.getElementById('name');

    function updateNameRequirement() {
        const hasEmployee = Boolean(employeeSelect?.value);
        accountName.required = !hasEmployee;
        accountName.disabled = hasEmployee;
    }

    employeeSelect?.addEventListener('change', updateNameRequirement);
    updateNameRequirement();
</script>
@endsection
