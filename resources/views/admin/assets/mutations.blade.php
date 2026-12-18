@extends('layouts.app')
@section('title','Mutasi Barang')
@section('content')
<div class="topbar topbar-actions"><div><h1>Mutasi Barang</h1><p>Riwayat pemindahan asset antar-ruangan.</p></div><a class="btn-submit" href="{{ route('assets.mutations.create') }}">+ Catat Mutasi</a></div><section class="account-management-card"><div class="table-wrapper"><table class="account-table"><thead><tr><th>Tanggal</th><th>Asset</th><th>Dari</th><th>Ke</th><th>Petugas</th><th>Keterangan</th></tr></thead><tbody>@forelse($rows as $r)<tr><td>{{ $r->tanggal_mutasi?->format('d/m/Y H:i') }}</td><td>#{{ $r->asset?->id }} · {{ $r->asset?->barang?->nama_barang }}</td><td>{{ $r->dariRuangan?->nama_ruangan ?? '—' }}</td><td>{{ $r->keRuangan?->nama_ruangan }}</td><td>{{ $r->diubahOleh?->name }}</td><td>{{ $r->keterangan }}</td></tr>@empty<tr><td colspan="6">Belum ada mutasi.</td></tr>@endforelse</tbody></table></div>@include('partials.pagination',['paginator'=>$rows])</section>
@endsection
