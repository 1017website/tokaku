@extends('superadmin.ops.layout')
@section('heading','Log Aktivitas')
@section('page-subtitle','Akses akun dan tindakan penting sejak pencatatan diaktifkan')
@section('panel')
<div class="box">
<form method="get" class="row">
    <input class="form-input" type="search" name="q" aria-label="Pencarian" placeholder="Pengguna, toko, tindakan…" value="{{ request('q') }}">
    @if(request('tenant'))<input type="hidden" name="tenant" value="{{ request('tenant') }}"><span class="tag">Tenant #{{ request('tenant') }}</span>@endif
    <input class="form-input" type="date" name="date" aria-label="Tanggal" value="{{ request('date') }}">
    <select name="result" class="form-input" aria-label="Hasil"><option value="">Semua hasil</option>@foreach(['berhasil','gagal'] as $v)<option @selected(request('result')===$v) value="{{ $v }}">{{ ucfirst($v) }}</option>@endforeach</select>
    <button class="btn-primary">Cari</button><a class="btn-secondary" href="{{ route('superadmin.activities') }}">Reset</a>
</form>
<div class="scroll"><table class="records">
<thead><tr><th>Waktu</th><th>Pengguna</th><th>Tenant</th><th>Tindakan</th><th>Hasil</th></tr></thead>
<tbody>
@forelse($activities as $event)
<tr><td data-label="Waktu">{{ date('d/m/Y H:i:s',strtotime($event->created_at)) }}</td>
<td data-label="Pengguna" class="wrap"><b>{{ $event->actor }}</b><small>{{ ucfirst($event->role) }} #{{ $event->actor_id }}</small></td>
<td data-label="Tenant" class="wrap">{{ $event->store ?? '—' }}</td>
<td data-label="Tindakan" class="wrap">{{ \App\Services\ActivityLog::label($event->action) }}<small>{{ $event->target }}</small></td>
<td data-label="Hasil"><span class="tag {{ $event->result==='gagal'?'bad':'' }}">{{ ucfirst($event->result) }}</span></td></tr>
@empty<tr><td colspan="5">Belum ada aktivitas yang sesuai.</td></tr>@endforelse
</tbody></table></div>
{{ $activities->links('superadmin.ops.pages') }}
</div>
@endsection
