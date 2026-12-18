@extends('layouts.app')
@section('title','Pemusnahan Asset')
@section('content')
<div class="topbar topbar-actions"><div><h1>Pemusnahan Asset</h1><p>Asset dipertahankan sebagai riwayat dan dinonaktifkan.</p></div><a class="btn-submit" href="{{ route('assets.disposals.create') }}">+ Catat Pemusnahan</a></div><section class="account-management-card"><div class="table-wrapper"><table class="account-table"><thead><tr><th>Tanggal</th><th>Asset</th><th>Alasan</th><th>Pencatat</th><th>Keterangan</th></tr></thead><tbody>@forelse($rows as $r)<tr><td>{{ $r->tanggal_pemusnahan?->format('d/m/Y') }}</td><td>#{{ $r->asset?->id }} · {{ $r->asset?->barang?->nama_barang }}</td><td>{{ $r->alasan }}</td><td>{{ $r->dicatatOleh?->name }}</td><td>{{ $r->keterangan }}</td></tr>@empty<tr><td colspan="5">Belum ada catatan pemusnahan.</td></tr>@endforelse</tbody></table></div>@include('partials.pagination',['paginator'=>$rows])</section>
@endsection
