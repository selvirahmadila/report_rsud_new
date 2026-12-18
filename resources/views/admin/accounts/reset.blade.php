@extends('layouts.app')

@section('title', 'Reset Password Akun - Layanan Pelaporan')

@section('content')
<div class="topbar">
    <div>
        <h1>Reset Password</h1>
        <p>{{ $account->name }} ({{ $account->username }})</p>
    </div>
</div>

@if ($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
@endif

<div class="form-card">
    <form action="{{ route('admin.users.password.update', $account->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-group">
            <label for="password">Password baru</label>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
            @error('password')<small class="error-text">{{ $message }}</small>@enderror
        </div>
        <div class="form-group">
            <label for="password_confirmation">Konfirmasi password baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
        </div>
        <div class="form-actions">
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-submit">Simpan Password</button>
        </div>
    </form>
</div>
@endsection
