@extends('superadmin.ops.layout')
@section('heading','Template Pesan')
@section('page-subtitle','Atur judul dan isi notifikasi otomatis')
@section('panel')
<form class="box row" method="get"><label for="key">Jenis pesan</label>
    <select id="key" name="key" class="form-input" onchange="this.form.submit()">
        @foreach($choices as $id=>$label)<option value="{{ $id }}" @selected($key===$id)>{{ $label }}</option>@endforeach
    </select>
    <span class="tag">{{ $template?'Disesuaikan':'Bawaan' }}</span>
</form>
<div class="split">
<section class="box">
    <form method="post" action="{{ route('superadmin.templates.save',$key) }}">
        @csrf @method('PUT')
        <h2>Edit pesan</h2>
        <label class="field">Judul<input id="subject" name="subject" class="form-input" maxlength="140" required value="{{ old('subject',$template->subject ?? '{judul}') }}"></label>
        <label class="field">Isi pesan<textarea rows="6" id="body" name="body" maxlength="2500" class="form-input" required>{{ old('body',$template->body ?? '{pesan}') }}</textarea></label>
        <small>Klik variabel untuk menyisipkan di posisi kursor. {pesan} memuat isi bawaan.</small>
        <div class="row" style="gap:6px;margin-top:10px">
        @foreach($variables as $name=>$value)<button class="btn-secondary" type="button" data-token="{{ '{'.$name.'}' }}">{{ '{'.$name.'}' }}</button>@endforeach
        </div>
        <div class="line"><button class="btn-primary">Simpan template</button></div>
    </form>
    @if($template)
    <form class="line" method="post" action="{{ route('superadmin.templates.reset',$key) }}" onsubmit="return confirm('Pulihkan template bawaan untuk pesan ini?')">@csrf @method('DELETE')<button class="btn-secondary">Pulihkan bawaan</button></form>
    @endif
</section>
<section class="box">
    <div class="row spread"><h2>Pratinjau teks</h2><span class="tag off">Data contoh</span></div>
    <div style="padding:22px;border-radius:14px;background:#e8f5f0;margin:18px 0">
        <strong id="preview-title" class="preview" style="font-size:18px"></strong>
        <p id="preview-body" class="preview" style="margin-top:10px"></p>
    </div>
    <small>{{ str_ends_with($key,'.email') ? 'Isi ini mengubah paragraf pembuka. Tabel rincian, catatan, logo, dan tombol email tetap ditampilkan.' : 'Isi ini menggantikan seluruh isi WhatsApp. Pertahankan {pesan} untuk menyertakan detail dan tautan bawaan.' }}</small>
    <small class="line">Berlaku untuk notifikasi baru. Pesan yang sudah masuk antrean tetap menggunakan isi sebelumnya.</small>
</section>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const vars = @json($variables);
    const subject = document.getElementById('subject'), body = document.getElementById('body');
    let field = body;
    const preview = el => el.value.replace(/\{(\w+)\}/g, (match,name) => Object.hasOwn(vars,name) ? vars[name] : match);
    function update() {
        document.getElementById('preview-title').textContent = preview(subject);
        document.getElementById('preview-body').textContent = preview(body);
    }
    [subject,body].forEach(el => { el.onfocus = () => field = el; el.oninput = update; });
    document.querySelectorAll('[data-token]').forEach(button => button.onclick = () => {
        if(button.dataset.token === '{pesan}') field = body;
        field.setRangeText(button.dataset.token,field.selectionStart,field.selectionEnd,'end');
        field.focus();
        update();
    });
    update();
})();
</script>
@endpush
