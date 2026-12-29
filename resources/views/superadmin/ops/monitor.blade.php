@extends('superadmin.ops.layout')
@section('heading','Monitor Sistem')
@section('page-subtitle','Kondisi layanan saat halaman dibuka')
@section('panel')
@php($recent = $last && now()->timestamp - $last < 300)
<div class="box row spread"><div><h2>Ringkasan layanan</h2><small>Diperiksa {{ now()->format('d/m/Y H:i:s') }} · {{ config('app.timezone') }}</small></div><a class="btn-secondary" href="{{ route('superadmin.monitor') }}">Periksa lagi</a></div>
<div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(min(310px,100%),1fr))">
    <section class="box"><h2>Database & antrean</h2>
        <div class="metric">{{ $database ? 'Terhubung' : 'Periksa database' }}</div>
        <small>{{ $backlog ?? '—' }} pesan belum terkirim, termasuk {{ $failed ?? '—' }} yang pernah gagal.</small>
        <div class="line"><a class="btn-secondary" href="{{ route('superadmin.messages',['state'=>'failed']) }}">Lihat kegagalan</a></div>
    </section>
    <section class="box"><h2>Penyimpanan</h2>
        <div class="metric">{{ $writable ? 'Dapat ditulis' : 'Periksa izin' }}</div>
        @if($total && $free !== false)<div class="meter"><i style="width:{{ max(0,min(100,100-100*$free/$total)) }}%"></i></div><small>{{ round($free/1073741824,2) }} GB tersedia dari {{ round($total/1073741824,2) }} GB pada disk server. Kuota akun cPanel bisa berbeda.</small>
        @else<small>Kapasitas disk tidak dilaporkan oleh hosting.</small>@endif
    </section>
    <section class="box"><h2>Cron notifikasi</h2><div class="metric">{{ $recent ? 'Baru berjalan' : ($last ? 'Perlu diperiksa' : 'Belum terpantau') }}</div>
        <small>Pemanggilan terakhir {{ $last ? date('d/m/Y H:i:s',$last) : 'belum tercatat' }}. Jika cache dibersihkan, tunggu satu putaran cron.</small>
        <div class="line"><span class="tag {{ config('notifications.enabled') ? '' : 'warn' }}">Notifikasi otomatis {{ config('notifications.enabled') ? 'aktif' : 'nonaktif' }}</span></div>
    </section>
    <section class="box"><h2>Email SMTP</h2><div class="metric">{{ !is_array($smtp) ? 'Belum diuji' : ($smtp['ok'] ? 'Terhubung' : 'Koneksi gagal') }}</div>
        <small>{{ $smtp['at'] ?? 'Uji koneksi tanpa mengirim email.' }}</small>
        <small>Email otomatis terakhir {{ $lastEmail ?? 'belum tercatat' }}</small>
        <form class="line" method="post" action="{{ route('superadmin.monitor.smtp') }}">@csrf<button class="btn-secondary">Uji koneksi SMTP</button></form>
    </section>
    <section class="box"><h2>WhatsApp</h2><div class="metric">{{ $wa }}</div>
        <small>Pengiriman otomatis {{ config('notifications.enabled') && config('notifications.whatsapp_enabled') ? 'aktif' : 'nonaktif' }}.</small>
        <div class="line"><a class="btn-secondary" href="{{ route('superadmin.notifications.index') }}">Kelola perangkat →</a></div>
    </section>
</div>
@endsection
