@extends('superadmin.ops.layout')
@section('heading','Riwayat Pesan')
@section('page-subtitle','Email dan WhatsApp otomatis')
@section('panel')
@php
    $states = ['waiting'=>'Menunggu','sent'=>'Terkirim','failed'=>'Gagal','cancelled'=>'Dibatalkan'];
@endphp
<div class="cards states">
@foreach($states as $value=>$label)
    <a class="box {{ request('state')===$value?'lead':'' }}" href="{{ route('superadmin.messages', ['state'=>$value]+request()->only('channel','q')) }}">
        <small>{{ $label }}</small><div class="metric">{{ $counts[$value] ?? 0 }}</div>
    </a>
@endforeach
</div>
<div class="box">
    <form method="get" class="row">
        <input type="search" name="q" class="form-input" placeholder="Tujuan atau judul pesan" aria-label="Cari pesan" value="{{ request('q') }}">
        <select class="form-input" name="channel" aria-label="Kanal"><option value="">Semua kanal</option><option value="email" @selected(request('channel')==='email')>Email</option><option value="whatsapp" @selected(request('channel')==='whatsapp')>WhatsApp</option></select>
        <select class="form-input" name="state" aria-label="Status"><option value="">Semua status</option>@foreach($states as $v=>$label)<option value="{{ $v }}" @selected(request('state')===$v)>{{ $label }}</option>@endforeach</select>
        <button class="btn-primary">Cari</button><a class="btn-secondary" href="{{ route('superadmin.messages') }}">Reset</a>
    </form>
    <div class="scroll"><table class="records">
    <thead><tr><th>Antrean</th><th>Tujuan</th><th>Pesan</th><th>Status</th><th>Tindakan</th></tr></thead>
    <tbody>
    @forelse($items as $item)
        @php
            $state=$item->delivery_state;
            $decoded=$item->channel==='email' ? json_decode($item->body,true) : null;
        @endphp
        <tr>
            <td data-label="Antrean">#{{ $item->id }}<small>{{ $item->created_at }}</small></td>
            <td data-label="Tujuan" class="wrap">{{ $item->recipient }}<small>{{ $item->channel==='email'?'Email':'WhatsApp' }}</small></td>
            <td data-label="Pesan" class="wrap"><details><summary>{{ $item->subject }}</summary><p class="preview">{{ $decoded['plain'] ?? $item->body }}</p></details></td>
            <td data-label="Status"><span class="tag {{ ['waiting'=>'warn','failed'=>'bad','cancelled'=>'off','sent'=>''][$state] }}">{{ $states[$state] }}</span>
                @if($state==='failed')
                    <small>{{ $item->last_error }} · {{ $item->attempts }}/10</small>
                    <small>{{ $item->attempts >= 10 ? 'Percobaan dihentikan' : 'Jadwal ulang '.$item->available_at }}</small>
                @else<small>{{ $item->sent_at ?? $item->cancelled_at ?? $item->available_at }}</small>@endif
            </td>
            <td data-label="Tindakan">
            @if($state==='failed' || ($state==='sent' && $item->reminder_days === null))
                <form method="post" action="{{ route('superadmin.messages.retry',$item->id) }}" onsubmit="return confirm('Kirim ulang ke penerima yang sama? Pastikan penerima memang membutuhkan pesan ini.')">
                    @csrf
                    <input type="hidden" name="mode" value="{{ $state==='sent'?'copy':'retry' }}">
                    <button class="btn-secondary">{{ $state==='sent'?'Kirim salinan':'Coba lagi' }}</button>
                </form>
            @else — @endif
            </td>
        </tr>
    @empty<tr><td colspan="5">Belum ada pesan yang sesuai.</td></tr>@endforelse
    </tbody></table></div>
    {{ $items->links('superadmin.ops.pages') }}
    <small class="line">Terkirim berarti server email atau gateway menerima pesan. Kirim salinan membuat pesan baru pada antrean. Tes manual tidak masuk antrean.</small>
</div>
@endsection
