@extends('superadmin.ops.layout')
@section('heading','Fitur Paket')
@section('page-subtitle','Batas akses modul untuk setiap paket langganan')
@section('panel')
<div class="box">
    <div class="row spread"><h2>Akses berdasarkan paket terakhir yang dibayar</h2><a class="btn-secondary" href="{{ route('superadmin.pricing.index') }}">Kelola harga →</a></div>
    <p class="note">Perubahan berlaku langsung untuk semua toko pada paket tersebut. Hak staf tetap mengikuti izin owner. Tenant tanpa paket berbayar tetap memiliki akses bawaan. Dashboard, profil dan tagihan selalu tersedia bagi owner.</p>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(350px,100%),1fr));gap:16px">
@forelse($plans as $plan)
<form class="box" method="post" action="{{ route('superadmin.features.update',$plan) }}">
    @csrf @method('PUT')
    <div class="row spread"><h2>{{ $plan->name }}</h2><span class="tag {{ $plan->is_active ? '' : 'off' }}">{{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}</span></div>
    <small>{{ $plan->priceLabel() }} · {{ $plan->duration_months }} bulan</small>
    <div class="line" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(136px,1fr));gap:16px">
        @foreach($modules as $key=>$label)
        <label class="row" style="cursor:pointer;font-size:13px"><input type="checkbox" name="modules[]" value="{{ $key }}" @checked($plan->enabled_modules === null || in_array($key,$plan->enabled_modules,true))>{{ $label }}</label>
        @endforeach
    </div>
    <div class="line row spread"><button type="button" class="btn-secondary" onclick="this.form.querySelectorAll('input[type=checkbox]').forEach(el=>el.checked=true)">Pilih semua</button><button class="btn-primary">Simpan fitur</button></div>
</form>
@empty<div class="box">Buat paket terlebih dahulu di Kelola Harga.</div>@endforelse
</div>
@endsection
