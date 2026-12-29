@extends('superadmin.ops.layout')
@section('heading','Bisnis SaaS')
@section('page-subtitle','Langganan Tokaku dan perkembangan tenant')
@section('panel')
@php
    $rp = fn($v) => 'Rp '.number_format($v,0,',','.');
    $current = $months->last();
    $last = $months[4];
    $peak = max(1,$months->max('amount'));
@endphp
<div class="cards">
    <div class="box lead"><small>Langganan · {{ $current['label'] }}</small><div class="metric">{{ $rp($current['amount']) }}</div><small>{{ $current['paid'] }} tagihan lunas bulan ini</small></div>
    <div class="box"><small>Tenant baru bulan ini</small><div class="metric">{{ $current['new'] }}</div><small>{{ $last['new'] ? sprintf('%+.1f%%',100*($current['new']/$last['new']-1)).' dibanding ' : '' }}{{ $last['new'] }} tenant baru bulan lalu</small></div>
    <div class="box"><small>Konversi trial sepanjang waktu</small><div class="metric">{{ $approved ? round(100*$converted/$approved,1).'%' : '—' }}</div><small>{{ $converted }} dari {{ $approved }} trial disetujui jadi pelanggan</small></div>
    <div class="box"><small>Estimasi churn bulan ini</small><div class="metric">{{ $openingCount ? round(100*$lost/$openingCount,1).'%' : '—' }}</div><small>{{ $lost }} dari {{ $openingCount }} pelanggan awal bulan belum memperpanjang setelah jatuh tempo</small></div>
</div>
<section class="box">
    <div class="row spread"><h2>Pendapatan langganan</h2><span class="tag">6 bulan · {{ $rp($months->sum('amount')) }}</span></div>
    <div class="scroll"><table><thead><tr><th>Bulan</th><th>Nilai paket</th><th style="width:35%">Perbandingan</th><th>Tagihan lunas</th><th>Tenant baru</th></tr></thead>
    <tbody>@foreach($months as $month)
        <tr><td>{{ $month['label'] }}</td><td><b>{{ $rp($month['amount']) }}</b></td>
        <td><div class="meter" style="margin-top:6px"><i style="width:{{ 100*$month['amount']/$peak }}%"></i></div></td>
        <td>{{ $month['paid'] }}</td><td>{{ $month['new'] }}</td></tr>
    @endforeach</tbody></table></div>
    <small>Nilai paket dihitung saat pembayaran disetujui, tanpa kode unik transfer. Omzet penjualan toko ditampilkan terpisah di Dashboard. Tenant baru mencakup pendaftar yang belum disetujui.</small>
</section>
<section class="box">
    <h2>Pelanggan yang belum memperpanjang · {{ $lapsed->total() }}</h2>
    <small>Dari {{ $paidCount }} tenant yang pernah membayar. Estimasi memakai tanggal akhir langganan terbaru, termasuk perpanjangan manual. Daftar ini tidak mengubah akses toko.</small>
    @forelse($lapsed as $tenant)
        <div class="line row spread"><b>{{ $tenant->name }}</b><span>Berakhir {{ $tenant->trial_ends_at->format('d/m/Y') }}</span><a class="btn-secondary" href="{{ route('superadmin.tenants.detail',$tenant) }}">Detail tenant →</a></div>
    @empty<p class="line">Belum ada langganan berbayar yang lewat jatuh tempo.</p>@endforelse
    {{ $lapsed->links('superadmin.ops.pages') }}
</section>
@endsection
