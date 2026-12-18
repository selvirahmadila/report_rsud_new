@extends('layouts.app')

@section('title', 'Penanganan Laporan #' . $report->id)

@section('content')
<div class="dashboard-topbar"><div><h1>Penanganan Laporan #{{ $report->id }}</h1><p>Dibuat {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB</p></div></div>
<section class="report-card">
    <h2>{{ $report->judul }}</h2>
    <p><strong>Pelapor:</strong> {{ $report->user?->name ?? '-' }}</p>
    <p><strong>Jenis:</strong> {{ ucfirst($report->jenis_laporan) }}</p>
    <p><strong>Ruangan:</strong> {{ $report->room?->nama_ruangan ?? $report->ruangan }}</p>
    @if ($report->barang)
        <p><strong>Barang terkait:</strong> {{ $report->barang->nama_barang }}</p>
    @endif
    <p><strong>Status:</strong> {{ ucfirst($report->status) }}</p>
    <h3>Deskripsi</h3><p>{{ $report->deskripsi }}</p>
    @if ($report->foto)<p><a href="{{ asset('storage/' . $report->foto) }}" target="_blank" rel="noopener">Buka foto laporan</a></p>@endif
    @include('partials.report-status-history', ['report' => $report])

    @if ($report->status === 'menunggu' && $report->penindak_id === null)
        <form method="POST" action="{{ route('user.handling.claim', $report->id) }}" onsubmit="return confirm('Ambil laporan ini untuk ditangani?')">
            @csrf<button type="submit" class="btn-submit">Ambil Laporan</button>
        </form>
    @elseif ($report->penindak_id !== null && $report->penindak_id !== auth()->id())
        <p>Laporan sedang ditangani oleh {{ $report->handler?->name ?? 'pegawai lain' }}.</p>
    @elseif ($report->penindak_id === auth()->id() && $report->status !== 'selesai')
        <form method="POST" action="{{ route('user.handling.update', $report->id) }}" enctype="multipart/form-data" class="form-card">
            @csrf @method('PUT')
            <div class="form-group"><label for="status">Status penanganan</label>
                <select id="status" name="status" required>
                    <option value="diproses" @selected(old('status', $report->status) === 'diproses')>Diproses</option>
                    <option value="selesai" @selected(old('status') === 'selesai')>Selesai</option>
                </select>
            </div>
            <div class="form-group"><label for="catatan">Catatan tindakan</label><textarea id="catatan" name="catatan" maxlength="5000">{{ old('catatan') }}</textarea></div>
            <div class="form-group"><label for="foto">Bukti foto (opsional)</label><input id="foto" name="foto" type="file" accept="image/*"></div>
            <h3>Biaya Perbaikan &amp; Sumber Dana</h3>
            <div class="inventory-form-grid">
                <div class="form-group"><label for="biaya_perbaikan">Biaya Perbaikan (Rp, opsional)</label><input id="biaya_perbaikan" name="biaya_perbaikan" type="number" min="0" step="0.01" value="{{ old('biaya_perbaikan', $financialRecord?->biaya_perbaikan) }}">@error('biaya_perbaikan')<small class="error-text">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="sumber_dana">Sumber Dana (opsional)</label><input id="sumber_dana" name="sumber_dana" maxlength="150" placeholder="Contoh: BLUD, APBD" value="{{ old('sumber_dana', $financialRecord?->sumber_dana) }}">@error('sumber_dana')<small class="error-text">{{ $message }}</small>@enderror</div>
            </div>
            <small>Biaya, sumber dana, status, dan catatan akan tercatat dalam riwayat penanganan.</small>
            <button type="submit" class="btn-submit">Simpan Penanganan</button>
        </form>
    @endif
</section>
@endsection
