@extends('superadmin.ops.layout')
@section('heading','Pengumuman')
@section('page-subtitle','Informasi untuk pengguna di halaman toko')
@section('panel')
@php($audiences = ['all'=>'Semua toko','trial'=>'Toko trial','active'=>'Toko aktif'])
<div class="split">
<form method="post" class="box" action="{{ route('superadmin.announcements.save', $edit ? ['id'=>$edit->id] : []) }}">
    @csrf
    <h2>{{ $edit ? 'Edit pengumuman' : 'Pengumuman baru' }}</h2>
    <small>Ditampilkan di dalam aplikasi. Tidak mengirim email atau WhatsApp.</small>
    <label class="field">Judul<input name="title" class="form-input" maxlength="120" value="{{ old('title',$edit->title ?? '') }}" required></label>
    <label class="field">Isi pengumuman<textarea name="body" class="form-input" rows="5" maxlength="2000" required>{{ old('body',$edit->body ?? '') }}</textarea></label>
    <label class="field">Penerima<select name="audience" class="form-input">@foreach($audiences as $v=>$label)<option value="{{ $v }}" @selected(old('audience',$edit->audience ?? '')===$v)>{{ $label }}</option>@endforeach</select></label>
    <label class="field">Mulai · {{ config('app.timezone') }}<input type="datetime-local" class="form-input" name="starts_at" required value="{{ old('starts_at', date('Y-m-d\TH:i', strtotime($edit->starts_at ?? 'now'))) }}"></label>
    <label class="field">Berakhir (opsional)<input type="datetime-local" class="form-input" name="ends_at" value="{{ old('ends_at', !empty($edit->ends_at) ? date('Y-m-d\TH:i',strtotime($edit->ends_at)) : '') }}"></label>
    <input type="hidden" name="published" value="0">
    <label class="row"><input type="checkbox" name="published" value="1" @checked(old('published',$edit->published ?? false))>Tayangkan sesuai jadwal</label>
    <div class="line row"><button class="btn-primary">Simpan pengumuman</button>@if($edit)<a class="btn-secondary" href="{{ route('superadmin.announcements') }}">Batal</a>@endif</div>
</form>
<section class="box">
<h2>Daftar pengumuman</h2>
@forelse($items as $item)
    @php($status = !$item->published ? 'Draf' : ($item->starts_at > now()->toDateTimeString() ? 'Terjadwal' : ($item->ends_at && $item->ends_at <= now()->toDateTimeString() ? 'Selesai' : 'Tayang')))
    <article class="line">
        <div class="row spread"><b style="overflow-wrap:anywhere">{{ $item->title }}</b><span class="tag {{ $status==='Tayang'?'':'off' }}">{{ $status }}</span></div>
        <small>{{ $audiences[$item->audience] }} · {{ date('d/m/Y H:i',strtotime($item->starts_at)) }} {{ $item->ends_at ? ' – '.date('d/m/Y H:i',strtotime($item->ends_at)) : '' }}</small>
        <p class="preview" style="margin:14px 0">{{ $item->body }}</p>
        <div class="row">
            <a class="btn-secondary" href="{{ route('superadmin.announcements',['edit'=>$item->id]) }}">Edit</a>
            <form method="post" action="{{ route('superadmin.announcements.remove',$item->id) }}" onsubmit="return confirm('Hapus pengumuman ini?')">@csrf @method('DELETE')<button class="btn-secondary" style="color:#be123c">Hapus</button></form>
        </div>
    </article>
@empty<p class="line">Belum ada pengumuman.</p>@endforelse
{{ $items->links('superadmin.ops.pages') }}
</section>
</div>
@endsection
