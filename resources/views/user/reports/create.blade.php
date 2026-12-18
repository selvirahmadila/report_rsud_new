@extends('layouts.app')

@section('title', 'Buat Laporan - Layanan Pelaporan')

@section('content')

<div class="report-card">

    <!-- HEADER -->
    <div class="report-header">

        <h1>
            Buat Laporan
        </h1>

        <p>
            Silakan isi formulir laporan dengan lengkap
            melalui Layanan Pelaporan RSUD PASAMAN BARAT.
        </p>

    </div>


    <!-- FORM -->
    <form
        action="{{ route('user.reports.store') }}"
        method="POST"
        enctype="multipart/form-data"
    >

        @csrf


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
                    @selected(old('jenis_laporan') == 'pelayanan')
                >
                    Pelayanan
                </option>

                <option
                    value="infrastruktur"
                    @selected(old('jenis_laporan') == 'infrastruktur')
                >
                    Infrastruktur
                </option>

            </select>

            @error('jenis_laporan')
                <small class="error-text">
                    {{ $message }}
                </small>
            @enderror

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
                value="{{ old('judul') }}"
                placeholder="Masukkan judul laporan"
                required
            >

            @error('judul')
                <small class="error-text">
                    {{ $message }}
                </small>
            @enderror

        </div>


        <!-- TUJUAN PENGIRIMAN -->
        <div class="location-section">

            <h2>
                Tujuan Pengiriman
            </h2>

            <p>
                Laporan akan masuk ke antrean penanganan user
                yang memiliki penempatan pada ruangan tujuan ini.
            </p>


            <!-- RUANGAN TUJUAN -->
            <div class="form-group">

                <label for="ruangan">
                    Ruangan Tujuan
                </label>

                <select
                    id="ruangan"
                    name="ruangan"
                    required
                >

                    <option value="">
                        -- Pilih Ruangan Tujuan --
                    </option>

                    @foreach ($ruangan as $item)

                        <option
                            value="{{ $item->id }}"
                            @selected(old('ruangan', $selectedRoomId) == $item->id)
                        >
                            {{ $item->nama_ruangan }}
                        </option>

                    @endforeach

                </select>

                @error('ruangan')
                    <small class="error-text">
                        {{ $message }}
                    </small>
                @enderror

            </div>

        </div>


        <!-- BARANG TERKAIT -->
        <div class="form-group">

            <label for="barang_id">
                Barang terkait
                <span>(Opsional)</span>
            </label>


            <select
                id="barang_id"
                name="barang_id"
            >

                <!-- PILIHAN DEFAULT -->
                <option value="">
                    -- Tidak terkait barang tertentu --
                </option>


                <!-- DATA BARANG -->
                @foreach ($barang as $item)

                    <option
                        value="{{ $item->id }}"
                        @selected(old('barang_id', $selectedBarangId) == $item->id)
                    >

                        {{ $item->nama_barang }}

                        ·

                        {{ $item->kategori?->nama_kategori ?? 'Tanpa kategori' }}

                        /

                        {{ $item->subkategori?->nama_subkategori ?? 'Tanpa subkategori' }}

                    </option>

                @endforeach

            </select>


            <small>
                Untuk laporan kerusakan barang, pilih barang agar admin dapat
                melihat nama barang dan ruangan yang terdampak.
            </small>


            <small>
                Barang tidak ditemukan?
                <a href="{{ route('user.inventory.index') }}">
                    Cari di daftar barang
                </a>
                atau hubungi admin untuk menambahkannya.
            </small>


            <small>
                Petugas ruangan tujuan yang mengambil laporan
                akan otomatis tercatat sebagai penanggung jawab kasus.
            </small>


            @error('barang_id')
                <small class="error-text">
                    {{ $message }}
                </small>
            @enderror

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
            >{{ old('deskripsi') }}</textarea>

            @error('deskripsi')
                <small class="error-text">
                    {{ $message }}
                </small>
            @enderror

        </div>


        <!-- FOTO -->
        <div class="form-group">

            <label for="foto">
                Foto Bukti
                <span>(Opsional)</span>
            </label>

            <input
                type="file"
                id="foto"
                name="foto"
                accept="image/*"
            >

            @error('foto')
                <small class="error-text">
                    {{ $message }}
                </small>
            @enderror

        </div>


        <!-- BUTTON -->
        <div class="form-actions">

            <a
                href="{{ route('user.dashboard') }}"
                class="btn-cancel"
            >
                Batal
            </a>


            <button
                type="submit"
                class="btn-submit"
            >
                Kirim Laporan
            </button>

        </div>

    </form>

</div>


<!-- TOM SELECT -->
@push('styles')

<link
    href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.css"
    rel="stylesheet"
>

@endpush


@push('scripts')

<script
    src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js">
</script>


<script>

document.addEventListener('DOMContentLoaded', function () {

    /*
     * DROPDOWN RUANGAN
     */
    const ruanganSelect = document.getElementById('ruangan');

    if (ruanganSelect) {

        new TomSelect(ruanganSelect, {

            create: false,

            allowEmptyOption: true,

            placeholder: '-- Cari ruangan tujuan --',

            searchField: [
                'text'
            ],

            maxOptions: 1000

        });

    }


    /*
     * DROPDOWN BARANG
     */
    const barangSelect = document.getElementById('barang_id');

    if (barangSelect) {

        new TomSelect(barangSelect, {

            create: false,

            allowEmptyOption: true,

            placeholder: '-- Cari barang berdasarkan nama atau kode --',

            searchField: [
                'text'
            ],

            maxOptions: 1000,

            sortField: {
                field: 'text',
                direction: 'asc'
            }

        });

    }

});

</script>

@endpush

@endsection
