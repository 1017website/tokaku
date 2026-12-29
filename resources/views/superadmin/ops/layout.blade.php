@extends('superadmin.layout')
@section('title')@yield('heading')@endsection
@section('page-title')@yield('heading')@endsection
@push('styles')
<style>
.ops{max-width:1160px;margin:4px auto 36px;font-size:14px;color:#162f2c;--border:#dfe8e6}
.ops .row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ops .spread{justify-content:space-between}
.ops .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:14px;margin-bottom:18px}
.ops .split{display:grid;grid-template-columns:minmax(0,5fr) minmax(0,6fr);gap:16px;align-items:start}
.ops .box{padding:21px;background:#fff;border:1px solid var(--border);border-radius:16px;margin-bottom:16px;min-width:0;box-shadow:0 2px 5px #162f2c04}
.ops .cards .box{margin:0}
.ops a.box{color:inherit;text-decoration:none}
.ops a.box:hover{border-color:#0f6e56}
.ops a.box.lead{color:white}
.ops .row>#key{flex-basis:320px}
@media(max-width:639px){
    .ops .cards.states{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
    .ops .states .metric{margin:2px 0}
    .ops .row>#key{order:3;flex-basis:100%;font-size:12px;padding:8px}
    .ops .records thead{display:none}
    .ops .records,.ops .records tbody,.ops .records tr{display:block}
    .ops .records tr{border-top:1px solid var(--border);padding:10px 0}
    .ops .records td{display:block;white-space:normal;overflow-wrap:anywhere;padding:5px 6px;border:0}
    .ops .records td[data-label]{display:grid;grid-template-columns:72px minmax(0,1fr);gap:0 6px}
    .ops .records td[data-label]::before{content:attr(data-label);color:#59706d;font-size:12px}
    .ops .records td[data-label]>*{grid-column:2;justify-self:start;max-width:100%}
}
.ops .lead{background:#085041;color:white;border-color:#085041}
.ops .lead small{color:#c7e8db}
.ops small,.ops .note{display:block;font-size:12.5px;line-height:1.6;color:#59706d;overflow-wrap:anywhere}
.ops h2{font-size:16px;font-weight:700;letter-spacing:-.3px}
.ops .metric{font-size:24px;font-weight:700;letter-spacing:-.8px;margin:8px 0;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.ops .tag{display:inline-block;padding:4px 10px;border-radius:15px;font-size:12px;background:#e7f5ee;color:#096449;font-weight:600}
.ops .warn{background:#fff3d8;color:#854d0e}.ops .off{color:#506174;background:#eef2f6}
.ops .bad{color:#ae283f;background:#fff0f3}
.ops .scroll{overflow:auto;margin:14px -6px}
.ops table{width:100%;text-align:left;font-size:13px;border-collapse:collapse}
.ops td,.ops th{padding:13px 10px;border-bottom:1px solid #edf1f0;vertical-align:top;white-space:nowrap}
.ops th{background:#f5f9f8;font-size:12px;font-weight:600;color:#49675d}
.ops td.wrap{white-space:normal;min-width:170px;overflow-wrap:anywhere;max-width:360px}
.ops summary{cursor:pointer;color:#0f6e56;font-weight:600}
.ops .line{border-top:1px solid var(--border);padding-top:16px;margin-top:16px}
.ops .field{display:block;margin:14px 0;font-size:13px;font-weight:600}
.ops .field .form-input{margin-top:6px;font-weight:400}
.ops .row>.form-input{flex:1 1 140px;min-width:0;width:auto;height:42px}
.ops .btn-secondary,.ops .btn-primary{justify-content:center;font-size:13px}
.ops .preview{white-space:pre-line;overflow-wrap:anywhere;font-size:14px;line-height:1.65}
.ops input[type=checkbox]{width:17px;height:17px;accent-color:#0f6e56}
.ops .meter{height:8px;border-radius:8px;background:#e6f0ec;overflow:hidden;min-width:100px}
.ops .meter i{background:#149978;height:100%;display:block;border-radius:8px}
@media(max-width:850px){.ops .split{grid-template-columns:minmax(0,1fr)}.ops .box{padding:16px}.ops .row{gap:8px}}
</style>
@endpush
@section('content')
<div class="ops">
    @if($errors->any())<div role="alert" class="box bad">{{ $errors->first() }}</div>@endif
    @yield('panel')
</div>
@endsection
