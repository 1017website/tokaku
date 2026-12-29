@extends('layouts.app')
@section('title','Kasir')
@section('page-title','Kasir')
@section('page-subtitle','Buat transaksi penjualan')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.pos-wrap{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:18px;min-height:calc(100vh - 170px)}
.pos-panel{background:#fff;border:1px solid #eef2f7;border-radius:18px;box-shadow:0 1px 3px rgba(15,23,42,.04)}
.category-tabs{display:flex;gap:10px;overflow-x:auto;padding:12px 2px 6px;scrollbar-width:thin}
.cat-btn{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;border:1.5px solid #e2e8f0;background:#fff;color:#334155;padding:10px 16px;border-radius:999px;font-size:13px;font-weight:700;cursor:pointer;font-family:Inter,sans-serif;transition:.15s}
.cat-btn .cat-ico{display:inline-flex;align-items:center;justify-content:center;flex-shrink:0}
.cat-btn.active{background:#0F6E56;border-color:#0F6E56;color:#fff}
.cat-btn.is-top{border-color:#fcd9a8;background:linear-gradient(135deg,#fef6e7,#fdeccb);color:#854f0b}
.cat-btn.is-top.active{border-color:transparent;background:linear-gradient(135deg,#f0a93e,#d9851a);color:#fff;box-shadow:0 2px 8px rgba(186,117,23,.25)}
.cat-btn.is-promo{border-color:#f6cdd6;background:linear-gradient(135deg,#fdf0f3,#fbdfe6);color:#993556}
.cat-btn.is-promo.active{border-color:transparent;background:linear-gradient(135deg,#d4537e,#993556);color:#fff;box-shadow:0 2px 8px rgba(153,53,86,.25)}
.cat-btn.is-bundling{border-color:#c2dbf5;background:linear-gradient(135deg,#eef5fd,#dceafa);color:#185fa5}
.cat-btn.is-bundling.active{border-color:transparent;background:linear-gradient(135deg,#378add,#185fa5);color:#fff;box-shadow:0 2px 8px rgba(24,95,165,.25)}
.product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;overflow:auto;padding:16px;max-height:calc(100vh - 285px)}
.product-card{background:#fff;border:1.5px solid #edf2f7;border-radius:16px;padding:12px 12px 14px;text-align:left;cursor:pointer;min-height:152px;transition:.15s;font-family:Inter,sans-serif;min-width:0;display:flex;flex-direction:column;position:relative}
.product-card .pc-name{flex:1}
.product-card .pc-price{margin-top:10px}
.stock-badge{position:absolute;top:8px;right:8px;z-index:2;font-size:10.5px;font-weight:600;line-height:1;padding:4px 8px;border-radius:99px;background:rgba(255,255,255,.92);color:#475569;border:1px solid #e2e8f0;backdrop-filter:blur(2px);box-shadow:0 1px 2px rgba(0,0,0,.05)}
.stock-badge.out{background:#fef2f2;color:#dc2626;border-color:#fecaca}
.stock-badge.low{background:#fffbeb;color:#b45309;border-color:#fde68a}
.product-card .product-img{flex-shrink:0}
.product-card>p{flex:1}
.product-card:hover{border-color:#0F6E56;box-shadow:0 8px 24px rgba(15,110,86,.08);transform:translateY(-1px)}
.product-card:disabled{opacity:.45;cursor:not-allowed;transform:none;box-shadow:none}
.product-img{width:100%;height:66px;background:#f8fafc;border-radius:12px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;overflow:hidden}
/* Kartu tanpa gambar: nama produk jadi fokus, tengah vertikal, lebih besar */
.product-card.no-photo{justify-content:center;align-items:center;text-align:center}
.pc-name-only{flex:1;display:flex;align-items:center;justify-content:center;text-align:center;font-size:15px;font-weight:800;color:#0f172a;line-height:1.3;width:100%;padding:6px 2px;word-break:break-word}
.product-card.no-photo .pc-price{text-align:center;align-self:center}
.cart-sticky{position:sticky;top:0;max-height:calc(100vh - 120px);display:flex;flex-direction:column}
.select-customer{width:100%;border:1.5px solid #e2e8f0;border-radius:10px;padding:9px 12px;font-size:13px;font-family:Inter,sans-serif;background:#fafafa;outline:none}
/* Tablet landscape (1025-1280px): rapatkan keranjang & perkecil kartu agar muat lebih banyak kolom */
@media(min-width:1025px) and (max-width:1280px){.pos-wrap{grid-template-columns:minmax(0,1fr) 300px;gap:14px}.product-grid{grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px;padding:12px}.product-card{min-height:148px;padding:10px}.product-img{height:58px}}
@media(max-width:1024px){.pos-wrap{grid-template-columns:1fr}.cart-sticky{position:relative;max-height:none}.product-grid{max-height:none;grid-template-columns:repeat(auto-fill,minmax(130px,1fr))}}
@media(max-width:640px){.product-grid{grid-template-columns:repeat(2,1fr);padding:12px}.pos-wrap{gap:12px}.cat-btn{padding:8px 14px}.product-card{min-height:148px}}
</style>
@endpush

@section('content')
@if(isset($activeShift) && $activeShift)
<div style="background:#f0fdf6;border:1px solid #bbf7d2;border-radius:12px;padding:10px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:8px;">
    <span style="font-size:13px;font-weight:600;color:#15803d;">Shift aktif &middot; {{ $activeShift->user->name ?? 'Kasir' }} &middot; dibuka {{ $activeShift->opened_at->translatedFormat('d M Y, H:i') }}</span>
    <a href="{{ route('tenant.shift.index') }}" style="font-size:12.5px;color:#15803d;font-weight:600;text-decoration:none;">Tutup Shift</a>
</div>
@endif

<div class="pos-wrap">
    <div class="pos-panel" style="display:flex;flex-direction:column;overflow:hidden;">
        <div style="padding:16px 18px;border-bottom:1px solid #f8fafc;">
            <button type="button" onclick="openDraftList()" id="draftBar" style="{{ ($drafts ?? collect())->count() ? '' : 'display:none;' }}width:100%;margin-bottom:12px;background:linear-gradient(135deg,#fff7ed,#ffedd5);border:1.5px solid #fed7aa;border-radius:12px;padding:11px 16px;display:flex;align-items:center;justify-content:space-between;cursor:pointer;font-family:Inter,sans-serif;">
                <span style="display:inline-flex;align-items:center;gap:9px;color:#b45309;font-weight:800;font-size:13.5px;">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    Draft Pesanan
                    <span id="draftCountBadge" style="background:#f59e0b;color:#fff;font-size:11px;font-weight:800;padding:1px 8px;border-radius:99px;">{{ ($drafts ?? collect())->count() }}</span>
                </span>
                <span style="font-size:12.5px;color:#c2701a;font-weight:600;">Lihat &amp; proses &rsaquo;</span>
            </button>
            <input type="text" id="searchProduct" placeholder="Cari nama produk..." class="form-input">
            <div class="category-tabs" id="categoryTabs">
                @if(isset($topProducts) && $topProducts->count())
                    <button type="button" class="cat-btn is-top active" data-category="top">
                        <span class="cat-ico"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 2l2.9 6.26L22 9.27l-5 4.87L18.18 22 12 18.56 5.82 22 7 14.14l-5-4.87 7.1-1.01L12 2z"/></svg></span>
                        Top Order
                    </button>
                @endif
                @foreach($categories as $category)
                    <button type="button" class="cat-btn {{ $category->type === 'promo' ? 'is-promo' : ($category->type === 'bundling' ? 'is-bundling' : '') }}" data-category="cat-{{ $category->id }}">
                        @if($category->type === 'promo')
                            <span class="cat-ico"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></span>
                        @elseif($category->type === 'bundling')
                            <span class="cat-ico"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg></span>
                        @endif
                        {{ $category->name }}
                    </button>
                @endforeach
                <button type="button" class="cat-btn {{ (isset($topProducts) && $topProducts->count()) ? '' : 'active' }}" data-category="all">Semua Produk</button>
            </div>
        </div>

        @if(isset($topProducts) && $topProducts->count())
        <div class="product-grid product-section" data-section="top">
            @foreach($topProducts as $product)
                @include('tenant.kasir.partials.product-card', ['product' => $product])
            @endforeach
        </div>
        @endif

        <div class="product-grid product-section" data-section="all" style="{{ (isset($topProducts) && $topProducts->count()) ? 'display:none;' : '' }}">
            @forelse($products as $product)
                @include('tenant.kasir.partials.product-card', ['product' => $product])
            @empty
                <div style="grid-column:1/-1;text-align:center;padding:60px 20px;color:#94a3b8;font-size:14px;">Belum ada produk aktif.</div>
            @endforelse
        </div>
    </div>

    <div class="pos-panel cart-sticky">
        <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;display:flex;justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:center;gap:8px;"><b style="font-size:14px;color:#0f172a;">Keranjang</b><span id="cartBadge" style="display:none;background:#0F6E56;color:#fff;font-size:11px;font-weight:700;padding:2px 7px;border-radius:99px;"></span><span id="draftEditBadge" style="display:none;background:#fff7ed;color:#b45309;border:1px solid #fed7aa;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:99px;"></span></div>
            <button id="btnClear" onclick="clearCart()" style="display:none;font-size:12px;color:#f43f5e;background:none;border:none;cursor:pointer;font-weight:600;">Kosongkan</button>
        </div>

        <div style="padding:12px 16px;border-bottom:1px solid #f8fafc;">
            <div @if(!$currentTenant->allowsModule('pelanggan')) hidden @endif>
            <label style="font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;display:block;">Pelanggan</label>
            <select id="customerSelect" class="select-customer">
                <option value="">Umum</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' - '.$customer->phone : '' }}</option>
                @endforeach
            </select>
            </div>
            <div style="margin-top:10px;">
                <label style="font-size:12px;font-weight:700;color:#64748b;margin-bottom:6px;display:block;">No. Meja <span style="color:#f43f5e;font-weight:600;">(wajib untuk draft)</span></label>
                <input type="text" id="tableNoInput" maxlength="20" placeholder="contoh: 5 / A3" style="width:100%;border:1.5px solid #e2e8f0;border-radius:8px;padding:8px 10px;font-size:13px;">
            </div>
        </div>

        <div id="cartItems" style="flex:1;overflow-y:auto;padding:0 16px;min-height:90px;"></div>

        <div style="padding:14px 16px;border-top:1px solid #f8fafc;display:flex;flex-direction:column;gap:9px;">
            <div style="display:flex;justify-content:space-between;"><span style="font-size:13px;color:#64748b;">Subtotal</span><b id="subtotalDisplay" style="font-size:13px;color:#0f172a;">Rp 0</b></div>
            <div id="promoRow" style="display:none;justify-content:space-between;align-items:center;"><span style="font-size:13px;color:#0F6E56;font-weight:600;">🎉 <span id="promoLabel">Promo</span></span><b id="promoDisplay" style="font-size:13px;color:#0F6E56;">- Rp 0</b></div>
            <div style="display:flex;justify-content:space-between;align-items:center;"><span style="font-size:13px;color:#64748b;">Diskon Manual</span><div style="display:flex;align-items:center;gap:5px;"><span style="font-size:12px;color:#9ca3af;">Rp</span><input type="text" inputmode="numeric" id="discountInput" value="0" oninput="formatThousand(this);recalculate()" style="width:92px;text-align:right;border:1.5px solid #e2e8f0;border-radius:8px;padding:6px 8px;font-size:13px;"></div></div>
            @if($taxEnabled)
            <div id="taxRow" style="display:flex;justify-content:space-between;"><span style="font-size:13px;color:#64748b;">{{ $taxName }} ({{ rtrim(rtrim(number_format($taxRate,2,',','.'),'0'),',') }}%)</span><b id="taxDisplay" style="font-size:13px;color:#0f172a;">Rp 0</b></div>
            @endif
            <div style="display:flex;justify-content:space-between;padding:11px 0;border-top:1.5px solid #f1f5f9;border-bottom:1.5px solid #f1f5f9;"><b style="font-size:15px;color:#0f172a;">Total</b><b id="totalDisplay" style="font-size:17px;color:#0F6E56;">Rp 0</b></div>
            <div><label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:5px;">Jumlah Bayar</label><input type="text" inputmode="numeric" id="paidInput" placeholder="0" oninput="formatThousand(this);recalculate()" class="form-input"></div>
            <div style="background:#f0fdf4;border-radius:10px;padding:9px 12px;display:flex;justify-content:space-between;"><b style="font-size:13px;color:#15803d;">Kembalian</b><b id="changeDisplay" style="font-size:14px;color:#15803d;">Rp 0</b></div>
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;">
                @foreach(['cash'=>'Tunai','qris'=>'QRIS','transfer'=>'Transfer'] as $v=>$l)
                <button id="pay-{{ $v }}" onclick="setPayment('{{ $v }}')" style="font-size:12.5px;font-weight:700;padding:9px;border-radius:9px;border:1.5px solid;cursor:pointer;font-family:Inter,sans-serif;{{ $loop->first?'background:#0F6E56;color:#fff;border-color:#0F6E56;':'background:#fff;color:#374151;border-color:#e2e8f0;' }}">{{ $l }}</button>
                @endforeach
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                <button onclick="saveDraft()" id="btnDraft" class="btn-secondary" style="justify-content:center;padding:13px;border-radius:12px;background:#fff7ed;color:#b45309;border:1.5px solid #fed7aa;font-weight:700;">Simpan Draft</button>
                <button onclick="showConfirmModal()" class="btn-primary" style="justify-content:center;padding:13px;border-radius:12px;">Proses Transaksi</button>
            </div>
        </div>
    </div>
</div>

<div id="modalKonfirmasi" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);align-items:center;justify-content:center;z-index:50;padding:16px;">
    <div style="background:#fff;border-radius:20px;width:100%;max-width:440px;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 24px 80px rgba(0,0,0,.18);">
        <div style="padding:20px 24px 16px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;"><div><b style="font-size:16px;color:#0f172a;">Konfirmasi Pesanan</b><p style="font-size:12px;color:#94a3b8;margin-top:2px;">Pastikan semua item sudah benar</p></div><button onclick="closeConfirmModal()" style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:22px;">×</button></div>
        <div style="overflow-y:auto;flex:1;padding:0 24px;"><div id="confirmItemList" style="padding:12px 0;"></div></div>
        <div style="padding:16px 24px;background:#f8fafc;border-top:1px solid #f1f5f9;border-radius:0 0 20px 20px;"><div id="confirmSummary" style="display:flex;flex-direction:column;gap:7px;margin-bottom:14px;"></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;"><button onclick="closeConfirmModal()" class="btn-secondary" style="justify-content:center;">Edit</button><button id="btnKonfirmasi" onclick="processTransaction()" class="btn-primary" style="justify-content:center;">Konfirmasi & Bayar</button></div></div>
    </div>
</div>

<div id="modalDraftList" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);align-items:center;justify-content:center;z-index:55;padding:16px;">
    <div style="background:#fff;border-radius:20px;width:100%;max-width:920px;max-height:82vh;display:flex;flex-direction:column;box-shadow:0 24px 80px rgba(0,0,0,.18);">
        <div style="padding:20px 24px 16px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;">
            <div><b style="font-size:16px;color:#0f172a;">Draft Pesanan</b><p style="font-size:12px;color:#94a3b8;margin-top:2px;">Pesanan belum dibayar, dikelompokkan per meja</p></div>
            <button onclick="closeDraftList()" style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:22px;">×</button>
        </div>
        <div id="draftListBody" style="overflow-y:auto;flex:1;padding:18px 24px;"></div>
    </div>
</div>

<div id="modalStruk" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);align-items:center;justify-content:center;z-index:60;padding:16px;">
    <div style="background:#fff;border-radius:20px;width:100%;max-width:360px;padding:28px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.15);">
        <h3 style="font-size:17px;font-weight:800;color:#0f172a;">Transaksi Berhasil!</h3><p id="modalInvoice" style="font-size:13px;color:#64748b;margin:8px 0 18px;"></p>
        <div style="display:flex;flex-direction:column;gap:8px;"><button id="btnCetakLangsung" onclick="cetakLangsungKasir()" class="btn-primary" style="justify-content:center;">Cetak Struk</button><button onclick="kirimWaKasir()" class="btn-secondary" style="justify-content:center;background:#dcfce7;color:#15803d;border-color:#bbf7d0;">Kirim Struk ke WhatsApp</button><a id="btnStruk" target="_blank" class="btn-secondary" style="justify-content:center;">Buka Struk (Browser)</a><a id="btnPdf" target="_blank" class="btn-secondary" style="justify-content:center;">Download PDF</a><button onclick="closeModal()" class="btn-secondary" style="justify-content:center;">Tutup</button><p id="cetakStatusKasir" style="font-size:12px;color:#64748b;margin-top:4px;"></p><div style="display:flex;align-items:center;justify-content:center;gap:8px;font-size:11.5px;color:#94a3b8;margin-top:2px;"><span>Mode printer:</span><button type="button" id="modePrinterBtn" onclick="togglePrinterMode()" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:4px 10px;font-size:11.5px;font-weight:700;color:#334155;cursor:pointer;font-family:Inter,sans-serif;">Auto</button></div></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
var cart = {}; var paymentMethod = 'cash';
var DRAFTS = @json($draftsJson ?? []);
var editingDraftId = null;  // jika tidak null, kasir sedang mengedit draft tsb
var TAX_ENABLED = {{ $taxEnabled ? 'true' : 'false' }}; var TAX_RATE = {{ (float) $taxRate }};
var promoState = { discount: 0, promo_id: null, label: null }; var promoTimer = null;
function calcTax(afterDiscount){ return TAX_ENABLED && TAX_RATE > 0 ? Math.round(afterDiscount * TAX_RATE / 100) : 0; }
function fmt(n){ return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
// Ambil nilai numeric murni dari input ber-separator (buang semua titik/non-digit)
function parseNum(id){ var el=document.getElementById(id); if(!el) return 0; return parseInt((el.value||'').replace(/[^0-9]/g,''),10)||0; }
// Format isi input jadi ber-titik ribuan saat diketik
function formatThousand(el){ var digits=(el.value||'').replace(/[^0-9]/g,''); el.value = digits ? parseInt(digits,10).toLocaleString('id-ID') : ''; }
function escapeHtml(v){ return String(v).replace(/[&<>'"]/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
function addToCart(id,name,price,stock){ id=String(id); price=parseFloat(price); stock=parseInt(stock); if(cart[id]){ if(cart[id].qty>=stock){alert('Stok '+name+' tidak mencukupi!');return;} cart[id].qty++; } else cart[id]={id:id,name:name,price:price,stock:stock,qty:1}; renderCart(); }
function changeQty(id,d){ id=String(id); if(!cart[id]) return; cart[id].qty+=d; if(cart[id].qty<=0) delete cart[id]; else if(cart[id].qty>cart[id].stock) cart[id].qty=cart[id].stock; renderCart(); }
function removeItem(id){ delete cart[String(id)]; renderCart(); }
function clearCart(){ cart={}; renderCart(); }
function renderCart(){ var c=document.getElementById('cartItems'), badge=document.getElementById('cartBadge'), clr=document.getElementById('btnClear'), keys=Object.keys(cart); if(!keys.length){ c.innerHTML='<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding:34px 0;text-align:center;color:#94a3b8;font-size:13px;">Keranjang kosong<br><span style="font-size:12px;color:#cbd5e1;margin-top:4px;">Klik produk untuk menambahkan</span></div>'; badge.style.display='none'; clr.style.display='none'; promoState={discount:0,promo_id:null,label:null}; recalculate(); return;} badge.textContent=keys.length; badge.style.display='inline'; clr.style.display='block'; var html=''; keys.forEach(function(id){var i=cart[id]; html+='<div style="display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid #f8fafc;"><div style="flex:1;min-width:0;"><p style="font-size:13px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">'+escapeHtml(i.name)+'</p><p style="font-size:12px;color:#0F6E56;font-weight:700;">'+fmt(i.price)+'</p></div><div style="display:flex;align-items:center;gap:5px;"><button onclick="changeQty(\''+id+'\',-1)" style="width:25px;height:25px;border-radius:7px;border:1.5px solid #e2e8f0;background:#fff;cursor:pointer;">−</button><b style="font-size:13px;min-width:20px;text-align:center;">'+i.qty+'</b><button onclick="changeQty(\''+id+'\',1)" style="width:25px;height:25px;border-radius:7px;border:1.5px solid #e2e8f0;background:#fff;cursor:pointer;">+</button></div><button onclick="removeItem(\''+id+'\')" style="background:none;border:none;color:#f43f5e;cursor:pointer;font-weight:800;">×</button></div>';}); c.innerHTML=html; recalculate(); scheduleFetchPromo(); }
function recalculate(){ var sub=0; Object.values(cart).forEach(function(i){sub+=i.price*i.qty;}); var manualDisc=parseNum('discountInput'); var promoDisc=promoState.discount||0; var disc=Math.max(manualDisc,promoDisc); var afterDisc=Math.max(0,sub-disc); var tax=calcTax(afterDisc); var tot=afterDisc+tax; var paid=parseNum('paidInput'); document.getElementById('subtotalDisplay').textContent=fmt(sub); var promoRow=document.getElementById('promoRow'); if(promoDisc>0){ promoRow.style.display='flex'; document.getElementById('promoLabel').textContent=promoState.label||'Promo'; document.getElementById('promoDisplay').textContent='- '+fmt(promoDisc); } else { promoRow.style.display='none'; } var taxEl=document.getElementById('taxDisplay'); if(taxEl) taxEl.textContent=fmt(tax); document.getElementById('totalDisplay').textContent=fmt(tot); document.getElementById('changeDisplay').textContent=fmt(Math.max(0,paid-tot)); }

// Ambil promo otomatis dari server berdasarkan isi keranjang (debounced).
function scheduleFetchPromo(){ if(!@json($currentTenant->allowsModule('promo'))) return; clearTimeout(promoTimer); promoTimer=setTimeout(fetchPromo,250); }
async function fetchPromo(){
    var items=Object.values(cart).map(function(i){return {id:parseInt(i.id),qty:i.qty,price:i.price};});
    if(!items.length){ promoState={discount:0,promo_id:null,label:null}; recalculate(); return; }
    try{
        var res=await fetch('{{ route("tenant.promo.calculate") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content')},body:JSON.stringify({items:items})});
        var data=await res.json();
        promoState={discount:parseInt(data.discount)||0,promo_id:data.promo_id||null,label:data.label||data.promo_name||null};
    }catch(e){ promoState={discount:0,promo_id:null,label:null}; }
    recalculate();
}
function setPayment(m){ paymentMethod=m; ['cash','qris','transfer'].forEach(function(v){var b=document.getElementById('pay-'+v); b.style.background=v===m?'#0F6E56':'#fff'; b.style.color=v===m?'#fff':'#374151'; b.style.borderColor=v===m?'#0F6E56':'#e2e8f0';}); }
function showConfirmModal(){ if(!Object.keys(cart).length){alert('Keranjang masih kosong!');return;} var sub=0; Object.values(cart).forEach(function(i){sub+=i.price*i.qty;}); var manualDisc=parseNum('discountInput'), promoDisc=promoState.discount||0, disc=Math.max(manualDisc,promoDisc), afterDisc=Math.max(0,sub-disc), tax=calcTax(afterDisc), total=afterDisc+tax, paid=parseNum('paidInput'); if(paymentMethod==='cash' && paid<total){alert('Jumlah bayar kurang dari total!');return;} var html=''; Object.values(cart).forEach(function(i){html+='<div style="display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9;"><div><b style="font-size:13.5px;color:#0f172a;">'+escapeHtml(i.name)+'</b><p style="font-size:12px;color:#64748b;">'+fmt(i.price)+' × '+i.qty+'</p></div><b style="font-size:13px;color:#0f172a;">'+fmt(i.price*i.qty)+'</b></div>';}); document.getElementById('confirmItemList').innerHTML=html; var taxLine = (TAX_ENABLED && tax>0) ? '<div style="display:flex;justify-content:space-between;"><span>{{ $taxName }} ('+TAX_RATE+'%)</span><b>'+fmt(tax)+'</b></div>' : ''; var promoLine = (promoDisc>0 && promoDisc>=manualDisc) ? '<div style="display:flex;justify-content:space-between;color:#0F6E56;"><span>🎉 '+escapeHtml(promoState.label||'Promo')+'</span><b>- '+fmt(promoDisc)+'</b></div>' : (manualDisc>0 ? '<div style="display:flex;justify-content:space-between;"><span>Diskon</span><b>- '+fmt(manualDisc)+'</b></div>' : ''); document.getElementById('confirmSummary').innerHTML='<div style="display:flex;justify-content:space-between;"><span>Subtotal</span><b>'+fmt(sub)+'</b></div>'+promoLine+taxLine+'<div style="display:flex;justify-content:space-between;border-top:1px solid #e2e8f0;padding-top:8px;"><b>Total</b><b style="color:#0F6E56;">'+fmt(total)+'</b></div>'; document.getElementById('modalKonfirmasi').style.display='flex'; }
function closeConfirmModal(){ document.getElementById('modalKonfirmasi').style.display='none'; }
async function processTransaction(){ var btn=document.getElementById('btnKonfirmasi'), disc=parseNum('discountInput'), paid=parseNum('paidInput'); btn.disabled=true; btn.textContent='Memproses...'; try{ var url = editingDraftId ? ('/kasir/draft/'+editingDraftId+'/checkout') : '{{ route("tenant.kasir.proses") }}'; var res=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content')},body:JSON.stringify({items:Object.values(cart).map(function(i){return {id:parseInt(i.id),qty:i.qty};}),paid_amount:paid,payment_method:paymentMethod,discount:disc,tax_rate:(TAX_ENABLED?TAX_RATE:0),customer_id:document.getElementById('customerSelect').value || null,table_no:(document.getElementById('tableNoInput').value||'').trim() || null})}); var data=await res.json(); if(data.success){ updateStockUI(data.stocks); closeConfirmModal(); window.lastTransactionId=data.transaction_id; document.getElementById('modalInvoice').textContent='Invoice '+(data.invoice_no || ('#'+data.transaction_id)); document.getElementById('btnStruk').href='/kasir/'+data.transaction_id+'/struk'; document.getElementById('btnPdf').href='/kasir/'+data.transaction_id+'/struk-pdf'; document.getElementById('cetakStatusKasir').textContent=''; document.getElementById('modalStruk').style.display='flex'; if(editingDraftId){ DRAFTS=DRAFTS.filter(function(d){return d.id!==editingDraftId;}); refreshDraftCount(); } exitDraftEdit(); clearCart(); document.getElementById('paidInput').value=''; document.getElementById('discountInput').value='0'; document.getElementById('customerSelect').value=''; document.getElementById('tableNoInput').value=''; promoState={discount:0,promo_id:null,label:null}; recalculate(); } else alert(data.message || 'Terjadi kesalahan.'); } catch(e){ alert('Gagal terhubung ke server.'); console.error(e); } finally{ btn.disabled=false; btn.textContent='Konfirmasi & Bayar'; } }
// ====== DRAFT (pesan dulu, bayar nanti) ======
function refreshDraftCount(){ var b=document.getElementById('draftCountBadge'); if(b){ b.textContent=DRAFTS.length; b.style.display=DRAFTS.length?'':'none'; } var bar=document.getElementById('draftBar'); if(bar){ bar.style.display=DRAFTS.length?'flex':'none'; } }
function exitDraftEdit(){ editingDraftId=null; var be=document.getElementById('draftEditBadge'); if(be){ be.style.display='none'; } var bd=document.getElementById('btnDraft'); if(bd){ bd.textContent='Simpan Draft'; } }
function enterDraftEdit(id,tableNo){ editingDraftId=id; var be=document.getElementById('draftEditBadge'); if(be){ be.textContent='Edit Draft · Meja '+(tableNo||'-'); be.style.display='inline'; } var bd=document.getElementById('btnDraft'); if(bd){ bd.textContent='Perbarui Draft'; } }

async function saveDraft(){
    if(!Object.keys(cart).length){ alert('Keranjang masih kosong!'); return; }
    var tableNo=(document.getElementById('tableNoInput').value||'').trim();
    if(!tableNo){ alert('Isi Nomor Meja dulu untuk menyimpan draft.'); document.getElementById('tableNoInput').focus(); return; }
    var btn=document.getElementById('btnDraft'); btn.disabled=true; var oldTxt=btn.textContent; btn.textContent='Menyimpan...';
    try{
        // Jika sedang mengedit draft: perbarui = hapus draft lama (stok balik) lalu simpan ulang.
        if(editingDraftId){
            await fetch('/kasir/draft/'+editingDraftId,{method:'DELETE',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content')}});
            DRAFTS=DRAFTS.filter(function(d){return d.id!==editingDraftId;});
        }
        var res=await fetch('{{ route("tenant.kasir.draft.store") }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content')},body:JSON.stringify({items:Object.values(cart).map(function(i){return {id:parseInt(i.id),qty:i.qty};}),paid_amount:0,payment_method:paymentMethod,discount:parseNum('discountInput'),tax_rate:(TAX_ENABLED?TAX_RATE:0),customer_id:document.getElementById('customerSelect').value||null,table_no:tableNo})});
        var data=await res.json();
        if(data.success){
            var sub=0; Object.values(cart).forEach(function(i){sub+=i.price*i.qty;});
            var cnt=Object.values(cart).reduce(function(a,i){return a+i.qty;},0);
            DRAFTS.push({id:data.transaction_id,table_no:tableNo,total:sub,count:cnt,created:new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit'}),items:Object.values(cart).map(function(i){return {name:i.name,qty:i.qty,price:i.price};})});
            refreshDraftCount(); exitDraftEdit(); clearCart();
            document.getElementById('tableNoInput').value=''; document.getElementById('discountInput').value='0'; document.getElementById('customerSelect').value=''; promoState={discount:0,promo_id:null,label:null}; recalculate();
        } else { alert(data.message||'Gagal menyimpan draft.'); }
    }catch(e){ alert('Gagal terhubung ke server.'); console.error(e); }
    finally{ btn.disabled=false; btn.textContent=editingDraftId?'Perbarui Draft':'Simpan Draft'; if(!editingDraftId) btn.textContent='Simpan Draft'; }
}

function openDraftList(){ renderDraftList(); document.getElementById('modalDraftList').style.display='flex'; }
function closeDraftList(){ document.getElementById('modalDraftList').style.display='none'; }
function renderDraftList(){
    var body=document.getElementById('draftListBody');
    if(!DRAFTS.length){ body.innerHTML='<div style="text-align:center;padding:40px 10px;color:#94a3b8;font-size:13px;">Belum ada draft pesanan.</div>'; return; }
    // Kelompokkan per nomor meja
    var groups={}; DRAFTS.forEach(function(d){ var k=d.table_no||'(tanpa meja)'; (groups[k]=groups[k]||[]).push(d); });
    var html='<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px;align-items:start;">';
    // Urutkan meja secara numerik bila berupa angka; sisanya alfabetis di belakang.
    var mejaKeys=Object.keys(groups).sort(function(a,b){
        var na=parseInt(a,10), nb=parseInt(b,10);
        var aNum=!isNaN(na)&&/^\d/.test(a), bNum=!isNaN(nb)&&/^\d/.test(b);
        if(aNum&&bNum) return na-nb;
        if(aNum) return -1;
        if(bNum) return 1;
        return a.localeCompare(b);
    });
    mejaKeys.forEach(function(meja){
        html+='<div style="border:1px solid #f1f5f9;border-radius:14px;overflow:hidden;background:#fffdf8;"><div style="font-size:12px;font-weight:800;color:#b45309;text-transform:uppercase;letter-spacing:.4px;padding:10px 13px;background:#fff7ed;border-bottom:1px solid #fbe6c8;">Meja '+escapeHtml(meja)+'</div><div style="padding:10px 12px;">';
        groups[meja].forEach(function(d){
            var itemsHtml='';
            (d.items||[]).forEach(function(it){
                itemsHtml+='<div style="display:flex;justify-content:space-between;gap:10px;font-size:12.5px;color:#475569;padding:2px 0;">'
                    +'<span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">'+escapeHtml(it.name)+' <span style="color:#94a3b8;">× '+it.qty+'</span></span>'
                    +'<span style="flex-shrink:0;color:#0f172a;font-weight:600;">'+fmt(it.price*it.qty)+'</span></div>';
            });
            html+='<div style="border:1px solid #f1f5f9;border-radius:12px;margin-bottom:9px;background:#fff;overflow:hidden;">'
                +'<div style="padding:11px 13px;border-bottom:1px solid #f5ecd9;">'
                    +'<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;">'
                        +'<b style="font-size:14px;color:#0f172a;">'+fmt(d.total)+'</b>'
                        +'<span style="font-size:11.5px;color:#94a3b8;">'+d.count+' item · '+escapeHtml(d.created)+'</span>'
                    +'</div>'
                    + itemsHtml
                +'</div>'
                +'<div style="display:flex;gap:8px;padding:9px 13px;">'
                    +'<button onclick="loadDraft('+d.id+')" style="flex:1;font-size:12.5px;font-weight:700;color:#fff;background:#0F6E56;border:none;border-radius:8px;padding:9px;cursor:pointer;">Proses / Edit</button>'
                    +'<button onclick="deleteDraft('+d.id+')" style="font-size:12.5px;font-weight:700;color:#f43f5e;background:#fff;border:1.5px solid #fecaca;border-radius:8px;padding:9px 14px;cursor:pointer;">Hapus</button>'
                +'</div>'
            +'</div>';
        });
        html+='</div></div>';
    });
    html+='</div>';
    body.innerHTML=html;
}

async function loadDraft(id){
    if(Object.keys(cart).length && !confirm('Keranjang saat ini akan diganti dengan isi draft. Lanjutkan?')) return;
    try{
        var res=await fetch('/kasir/draft/'+id); var data=await res.json();
        if(!data.success){ alert('Draft tidak ditemukan.'); return; }
        cart={};
        data.items.forEach(function(i){ cart[String(i.id)]={id:String(i.id),name:i.name,price:parseFloat(i.price),stock:parseInt(i.stock),qty:parseInt(i.qty)}; });
        document.getElementById('tableNoInput').value=data.table_no||'';
        if(data.customer_id){ var sel=document.getElementById('customerSelect'); sel.value=data.customer_id; if(window.jQuery) jQuery(sel).trigger('change'); }
        enterDraftEdit(id,data.table_no);
        renderCart(); closeDraftList();
    }catch(e){ alert('Gagal memuat draft.'); console.error(e); }
}

async function deleteDraft(id){
    if(!confirm('Hapus draft ini? Stok produk akan dikembalikan.')) return;
    try{
        var res=await fetch('/kasir/draft/'+id,{method:'DELETE',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').getAttribute('content')}});
        var data=await res.json();
        if(data.success){ DRAFTS=DRAFTS.filter(function(d){return d.id!==id;}); if(editingDraftId===id) exitDraftEdit(); refreshDraftCount(); renderDraftList(); }
        else alert(data.message||'Gagal menghapus draft.');
    }catch(e){ alert('Gagal terhubung ke server.'); console.error(e); }
}
document.getElementById('modalDraftList').addEventListener('click', function(e){ if(e.target===this) closeDraftList(); });

function closeModal(){ document.getElementById('modalStruk').style.display='none'; }
document.getElementById('searchProduct').addEventListener('input', filterProducts);
document.getElementById('categoryTabs').addEventListener('click', function(e){ var btn=e.target.closest('.cat-btn'); if(!btn) return; document.querySelectorAll('.cat-btn').forEach(function(b){b.classList.remove('active')}); btn.classList.add('active'); document.querySelectorAll('.product-section').forEach(function(sec){sec.style.display = (btn.dataset.category==='top' ? sec.dataset.section==='top' : sec.dataset.section==='all') ? 'grid':'none';}); filterProducts(); });
function filterProducts(){ var q=document.getElementById('searchProduct').value.toLowerCase(); var active=document.querySelector('.cat-btn.active').dataset.category; document.querySelectorAll('.product-section[style*="grid"], .product-section:not([style])').forEach(function(section){ section.querySelectorAll('.product-card').forEach(function(c){ var matchSearch=c.dataset.search.includes(q); var pin=c.dataset.pinnedCats||''; var pinnedMatch=false; if(pin==='all') pinnedMatch=true; else if(pin){ pinnedMatch=pin.split(',').map(function(x){return 'cat-'+x;}).indexOf(active)!==-1; } var matchCat=active==='all' || active==='top' || c.dataset.category===active || pinnedMatch; c.style.display = (matchSearch && matchCat) ? '' : 'none'; }); }); }
document.addEventListener('click', function(e){ var card=e.target.closest('.product-card'); if(card && !card.disabled) addToCart(card.dataset.id, card.dataset.name, card.dataset.price, card.dataset.stock); });

// Update tampilan stok kartu produk tanpa reload. stocks = { id: stokBaru }
function updateStockUI(stocks){
    if(!stocks) return;
    Object.keys(stocks).forEach(function(id){
        var stok = parseInt(stocks[id]);
        // satu produk bisa muncul di beberapa section (Semua / Top Order)
        document.querySelectorAll('.product-card[data-id="'+id+'"]').forEach(function(card){
            card.dataset.stock = stok;
            var label = card.querySelector('.stock-label');
            if(label){
                label.classList.remove('out','low');
                if(stok <= 0){ label.textContent='Habis'; label.classList.add('out'); }
                else { label.textContent='Stok '+stok; }
            }
            card.disabled = stok <= 0;
        });
    });
}
document.getElementById('modalKonfirmasi').addEventListener('click', function(e){ if(e.target===this) closeConfirmModal(); });
document.getElementById('modalStruk').addEventListener('click', function(e){ if(e.target===this) closeModal(); });
if (window.jQuery && jQuery.fn.select2) { jQuery('#customerSelect').select2({ width: '100%', placeholder: 'Pilih pelanggan', allowClear: true }); }
renderCart();

// ===== Cetak Langsung ESC/POS (QZ Tray untuk PC, RawBT untuk Android/Tablet) =====
// Deteksi perangkat tidak hanya andalkan string "Android" di user-agent,
// karena sebagian tablet (mis. Advan) memakai UA mode desktop sehingga
// terdeteksi salah. Kombinasikan: UA mobile/tablet + dukungan layar sentuh.
// Kasir juga bisa memaksa mode lewat preferensi tersimpan (localStorage).
function detectPrinterMode(){
    // 1) Setting toko (ditentukan owner di Pengaturan Toko) paling menentukan.
    var storeMode = @json($currentTenant->print_mode ?? 'auto');
    if (storeMode === 'rawbt' || storeMode === 'qz') return storeMode;

    // 2) Preferensi manual per-perangkat (bila toko diset 'auto').
    try {
        var pref = localStorage.getItem('tokaku_print_mode');
        if (pref === 'rawbt' || pref === 'qz') return pref;
    } catch(e){}

    // 3) Deteksi otomatis.
    var ua = navigator.userAgent || '';
    var isDesktopOS = /Windows NT|Macintosh|CrOS|Linux x86/i.test(ua);
    var isMobileUA  = /Android|iPhone|iPad|iPod|Mobile|Tablet|Touch/i.test(ua);
    var isTouch     = (navigator.maxTouchPoints || 0) > 0 || ('ontouchstart' in window);

    if (isMobileUA) return 'rawbt';
    if (isTouch && !isDesktopOS) return 'rawbt';
    return 'qz';
}
// Siklus mode manual per-perangkat (hanya berlaku bila toko diset 'auto').
function togglePrinterMode(){
    var storeMode = @json($currentTenant->print_mode ?? 'auto');
    if (storeMode === 'rawbt' || storeMode === 'qz') {
        setCetakStatus('Mode printer dikunci oleh Pengaturan Toko.');
        return;
    }
    var cur = 'auto';
    try { cur = localStorage.getItem('tokaku_print_mode') || 'auto'; } catch(e){}
    var next = cur === 'auto' ? 'rawbt' : (cur === 'rawbt' ? 'qz' : 'auto');
    try {
        if (next === 'auto') localStorage.removeItem('tokaku_print_mode');
        else localStorage.setItem('tokaku_print_mode', next);
    } catch(e){}
    refreshPrinterModeLabel();
}
function refreshPrinterModeLabel(){
    var btn = document.getElementById('modePrinterBtn');
    if (!btn) return;
    var storeMode = @json($currentTenant->print_mode ?? 'auto');
    if (storeMode === 'rawbt') { btn.textContent = 'RawBT (diatur toko)'; btn.style.cursor='default'; return; }
    if (storeMode === 'qz')    { btn.textContent = 'QZ Tray (diatur toko)'; btn.style.cursor='default'; return; }
    var pref = 'auto';
    try { pref = localStorage.getItem('tokaku_print_mode') || 'auto'; } catch(e){}
    btn.textContent = pref === 'rawbt' ? 'RawBT (Android/Tablet)'
                    : pref === 'qz'    ? 'QZ Tray (PC)'
                    : 'Auto (' + (detectPrinterMode() === 'rawbt' ? 'RawBT' : 'QZ') + ')';
}
document.addEventListener('DOMContentLoaded', refreshPrinterModeLabel);
function setCetakStatus(m){ var el=document.getElementById('cetakStatusKasir'); if(el) el.textContent=m||''; }

function cetakLangsungKasir(){
    var id = window.lastTransactionId;
    if(!id){ setCetakStatus('Transaksi tidak ditemukan.'); return; }
    var escposUrl = '/kasir/'+id+'/escpos';
    if (detectPrinterMode() === 'rawbt') {
        // Ambil data ESC/POS (base64), lalu kirim LANGSUNG ke RawBT via skema
        // base64. Tidak mengirim URL, sehingga alamat sumber tidak ikut tercetak.
        setCetakStatus('Menyiapkan struk...');
        fetch(escposUrl)
            .then(function(r){ return r.json(); })
            .then(function(data){
                setCetakStatus('Mengirim ke RawBT...');
                var intent = 'rawbt:base64,' + data.base64;
                // Sebagian Android membatasi panjang URL intent (~sekitar 8000 char).
                // Bila data terlalu panjang (mis. ada logo), fallback ke mode URL.
                if (intent.length > 7500) {
                    window.location.href = 'rawbt:' + new URL(escposUrl, window.location.origin).href;
                } else {
                    window.location.href = intent;
                }
                setTimeout(function(){ setCetakStatus('Jika tidak tercetak, buka RawBT lalu pilih printer Bluetooth (bukan Emulator).'); }, 1500);
            })
            .catch(function(err){ console.error(err); setCetakStatus('Gagal menyiapkan struk.'); });
        return;
    }
    if (typeof qz === 'undefined') { setCetakStatus('Library QZ Tray gagal dimuat.'); return; }
    setCetakStatus('Menghubungkan ke QZ Tray...');
    (qz.websocket.isActive() ? Promise.resolve() : qz.websocket.connect())
        .then(function(){ return fetch(escposUrl).then(function(r){ return r.json(); }); })
        .then(function(data){
            return qz.printers.getDefault().then(function(printer){
                var cfg = qz.configs.create(printer, { encoding: 'ISO-8859-1' });
                return qz.print(cfg, [{ type:'raw', format:'base64', data:data.base64 }]);
            });
        })
        .then(function(){ setCetakStatus('Struk berhasil dikirim ke printer.'); })
        .catch(function(err){ console.error(err); setCetakStatus('Gagal: pastikan QZ Tray berjalan di PC ini.'); });
}

function kirimWaKasir(){
    var id = window.lastTransactionId;
    if(!id){ setCetakStatus('Transaksi tidak ditemukan.'); return; }
    setCetakStatus('Menyiapkan struk WhatsApp...');
    fetch('/kasir/'+id+'/whatsapp')
        .then(function(r){ return r.json(); })
        .then(function(data){
            var input = prompt('Masukkan nomor WhatsApp pembeli\n(contoh: 081234567890)', data.phone || '');
            if(input === null){ setCetakStatus(''); return; }   // batal
            var phone = input.replace(/[^0-9]/g, '');
            if(phone.charAt(0) === '0'){ phone = '62' + phone.slice(1); }
            else if(phone.charAt(0) === '8'){ phone = '62' + phone; }
            if(phone.length < 9){ setCetakStatus('Nomor WhatsApp tidak valid.'); return; }
            var url = 'https://api.whatsapp.com/send/?phone=' + phone + '&text=' + encodeURIComponent(data.text);
            window.open(url, '_blank');
            setCetakStatus('Membuka WhatsApp ke '+phone+'...');
        })
        .catch(function(err){ console.error(err); setCetakStatus('Gagal menyiapkan struk WhatsApp.'); });
}
</script>
<script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.js"></script>
@endpush
