@extends('layouts.app')

@section('title', 'Edit Laporan')

@section('content')

<div class="report-card">

    <!-- HEADER -->
    <div class="report-header">

        <h1>Edit Laporan</h1>

        <p>
            Perbarui laporan Anda selama status masih menunggu.
        </p>

    </div>

    <!-- ERROR VALIDASI -->
    @if ($errors->any())

        <div class="form-error">

            <strong>Periksa kembali data Anda:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif


    <!-- FORM -->
    <form
        action="{{ route('user.reports.update', $report->id) }}"
        method="POST"
        enctype="multipart/form-data"
    >

        @csrf
        @method('PUT')


        <!-- JENIS LAPORAN -->
        <div class="form-group">

            <label for="jenis_laporan">
                Jenis Laporan
            </label>

            <select
                id="jenis_laporan"
                name="jenis_laporan"
                required
            >

                <option value="">
                    -- Pilih Jenis Laporan --
                </option>

                <option
                    value="pelayanan"
                    {{ old('jenis_laporan', $report->jenis_laporan) === 'pelayanan' ? 'selected' : '' }}
                >
                    Pelayanan
                </option>

                <option
                    value="infrastruktur"
                    {{ old('jenis_laporan', $report->jenis_laporan) === 'infrastruktur' ? 'selected' : '' }}
                >
                    Infrastruktur
                </option>

            </select>

        </div>


        <!-- JUDUL -->
        <div class="form-group">

            <label for="judul">
                Judul Laporan
            </label>

            <input
                type="text"
                id="judul"
                name="judul"
                value="{{ old('judul', $report->judul) }}"
                placeholder="Masukkan judul laporan"
                required
            >

        </div>


        <!-- LOKASI -->
        <div class="location-section">

            <h2>
                Lokasi
            </h2>

            <div>
                <div class="form-group">

                    <label for="ruangan">
                        Ruangan
                    </label>

                    <select id="ruangan" name="ruangan" required>
                        <option value="">-- Pilih Ruangan --</option>
                        @foreach ($ruangan as $item)
                            <option value="{{ $item->id }}" {{ old('ruangan', $selectedRoomId) == $item->id ? 'selected' : '' }}>
                                {{ $item->nama_ruangan }}
                            </option>
                        @endforeach
                    </select>
                    @error('ruangan')<small class="error-text">{{ $message }}</small>@enderror

                </div>

            </div>

        </div>


        <div class="form-group">
            <label for="barang_id">Barang terkait <span>(Opsional)</span></label>
            <select id="barang_id" name="barang_id">
                <option value="">-- Tidak terkait barang tertentu --</option>
                @foreach ($barang as $item)
                    <option value="{{ $item->id }}" @selected(old('barang_id', $report->barang_id) == $item->id)>
                        {{ $item->nama_barang }} · {{ $item->kategori?->nama_kategori ?? 'Tanpa kategori' }} / {{ $item->subkategori?->nama_subkategori ?? 'Tanpa subkategori' }}
                    </option>
                @endforeach
            </select>
            <small>Pilih barang jika laporan berkaitan dengan kerusakan aset.</small>
            @error('barang_id')<small class="error-text">{{ $message }}</small>@enderror
        </div>


        <!-- DESKRIPSI -->
        <div class="form-group">

            <label for="deskripsi">
                Deskripsi Laporan
            </label>

            <textarea
                id="deskripsi"
                name="deskripsi"
                rows="6"
                maxlength="5000"
                placeholder="Jelaskan kondisi atau permasalahan yang dilaporkan..."
                required
            >{{ old('deskripsi', $report->deskripsi) }}</textarea>

        </div>


        <!-- FOTO LAMA -->
        @if ($report->foto)

            <div class="form-group">

                <label>
                    Foto Saat Ini
                </label>

                @if (file_exists(storage_path('app/public/' . $report->foto)))

                    <div class="current-report-photo">

                        <img
                            src="{{ asset('storage/' . $report->foto) }}"
                            alt="Foto laporan"
                            class="report-photo-preview"
                        >

                    </div>

                @else

                    <p class="no-photo">
                        Foto sebelumnya tidak tersedia.
                    </p>

                @endif

            </div>

        @endif


        <!-- FOTO BARU -->
        <div class="form-group">

            <label for="foto">
                Ganti Foto
                <span>(Opsional)</span>
            </label>

            <input
                type="file"
                id="foto"
                name="foto"
                accept="image/*"
            >

            <small>
                Kosongkan jika tidak ingin mengganti foto.
            </small>

        </div>


        <!-- BUTTON -->
        <div class="form-actions">

            <a
                href="{{ route('user.reports.show', $report->id) }}"
                class="btn-cancel"
            >
                Batal
            </a>

            <button
                type="submit"
                class="btn-submit"
            >
                Simpan Perubahan
            </button>

        </div>

    </form>

</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css" rel="stylesheet">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    ['ruangan', 'barang_id'].forEach(function (fieldId) {
        const field = document.getElementById(fieldId);
        if (field && window.TomSelect) {
            new TomSelect(field, {
                create: false,
                allowEmptyOption: true,
                searchField: ['text'],
                maxOptions: 1000,
            });
        }
    });
});
</script>
@endpush

@endsection
