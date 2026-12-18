<section class="report-status-history">
    <h3>Riwayat Status</h3>
    @php
        $statusEvents = $report->statusHistories->map(function ($history) {
            return [
                'status' => $history->status,
                'time' => $history->created_at?->format('d/m/Y H:i') ?? '-',
                'sort' => $history->created_at?->timestamp ?? 0,
                'actor' => $history->changedBy?->pegawai?->nama ?? $history->changedBy?->name ?? ($history->status === 'menunggu' ? 'Pengirim laporan' : 'Pelaku perubahan lama tidak tercatat'),
                'inferred' => false,
            ];
        });

        if ($statusEvents->where('status', 'menunggu')->isEmpty()) {
            $statusEvents->push([
                'status' => 'menunggu',
                'time' => $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
                'sort' => $report->created_at?->timestamp ?? 0,
                'actor' => 'Data awal laporan',
                'inferred' => true,
            ]);
        }

        if ($statusEvents->where('status', $report->status)->isEmpty()) {
            $statusEvents->push([
                'status' => $report->status,
                'time' => $report->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-',
                'sort' => $report->updated_at?->timestamp ?? 0,
                'actor' => 'Pelaku perubahan lama tidak tercatat',
                'inferred' => true,
            ]);
        }

        $statusEvents = $statusEvents->sortBy('sort');
    @endphp
    @if ($statusEvents->isEmpty())
        <p class="report-history-empty">Riwayat status belum tersedia.</p>
    @else
        <ol>
            @foreach ($statusEvents as $event)
                <li>
                    <strong>{{ ucfirst($event['status']) }}</strong>
                    <span>
                        {{ $event['time'] }} · {{ $event['actor'] }}
                        @if ($event['inferred']) <em>(ditampilkan dari data laporan lama)</em> @endif
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</section>

@if ($report->barang)
    <section class="report-status-history">
        <h3>Kondisi Barang &amp; Penanggung Jawab</h3>
        <p><strong>{{ $report->barang->nama_barang }}</strong></p>
        <p><strong>Kondisi barang saat ini:</strong> {{ ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan', 'tidak_aktif' => 'Tidak Aktif'][$report->barang->kondisi] ?? ucfirst($report->barang->kondisi) }}</p>
        <p><strong>Penanggung jawab laporan:</strong> {{ $report->handler?->pegawai?->nama ?? $report->handler?->name ?? 'Belum ditangani' }}</p>
    </section>
@endif

<section class="report-status-history">
    <h3>Aktivitas Penanganan</h3>
    @if ($report->actions->isEmpty())
        <p class="report-history-empty">Belum ada catatan penanganan.</p>
    @else
        <ol>
            @foreach ($report->actions as $action)
                <li>
                    <strong>{{ ['diambil' => 'Laporan diambil', 'catatan' => 'Catatan / biaya perbaikan', 'status' => 'Status penanganan', 'diarahkan' => 'Ruangan laporan diperbarui'][$action->aksi] ?? ucfirst($action->aksi) }}</strong>
                    <span>{{ $action->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} · {{ $action->user?->name ?? 'Pengguna sistem' }}</span>
                    @if ($action->status)<p>Status: {{ ucfirst($action->status) }}</p>@endif
                    @if ($action->catatan)<p>{{ $action->catatan }}</p>@endif
                    @if ($action->foto)<p><a href="{{ asset('storage/' . $action->foto) }}" target="_blank" rel="noopener">Buka bukti penanganan</a></p>@endif
                    @if ($action->biaya_perbaikan !== null)<p><strong>Biaya perbaikan:</strong> Rp {{ number_format((float) $action->biaya_perbaikan, 0, ',', '.') }}</p>@endif
                    @if ($action->sumber_dana)<p><strong>Sumber dana:</strong> {{ $action->sumber_dana }}</p>@endif
                </li>
            @endforeach
        </ol>
    @endif
</section>

<section class="report-status-history">
    <h3>Riwayat Kerusakan &amp; Perbaikan</h3>
    @if ($report->historiPerbaikan->isEmpty())
        <p class="report-history-empty">Belum ada catatan perbaikan untuk barang ini. Biaya dan sumber dana yang dicatat saat penanganan tetap terlihat pada Aktivitas Penanganan.</p>
    @else
        <ol>
            @foreach ($report->historiPerbaikan as $repair)
                <li>
                    <strong>{{ ['dilaporkan' => 'Kerusakan Dilaporkan', 'dalam_perbaikan' => 'Dalam Perbaikan', 'selesai' => 'Perbaikan Selesai', 'tidak_dapat_diperbaiki' => 'Tidak Dapat Diperbaiki'][$repair->status] ?? ucfirst($repair->status) }}</strong>
                    <span>{{ $repair->tanggal_lapor?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} · {{ $repair->penanggungJawab?->pegawai?->nama ?? $repair->penanggungJawab?->name ?? 'Penanggung jawab belum ditetapkan' }}</span>
                    <p>{{ $repair->deskripsi_kerusakan }}</p>
                    @if ($repair->tanggal_perbaikan)<p><strong>Tanggal perbaikan:</strong> {{ $repair->tanggal_perbaikan->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>@endif
                    <p><strong>Biaya:</strong> Rp {{ number_format((float) $repair->biaya_perbaikan, 0, ',', '.') }} · <strong>Sumber dana:</strong> {{ $repair->sumber_dana ?: 'Belum dicatat' }}</p>
                    @if ($repair->catatan)<p>{{ $repair->catatan }}</p>@endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
