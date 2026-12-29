@extends('superadmin.layout')
@section('title', $tenant->name)
@section('page-title', $tenant->name)
@section('page-subtitle', 'Detail dan statistik tenant')

@section('header-actions')
<a href="{{ route('superadmin.tenants') }}" class="btn-secondary">&larr; Kembali</a>
@endsection

@section('content')
<div style="display:flex;flex-wrap:wrap;gap:12px;align-items:start;margin-bottom:16px">
    <a class="btn-secondary" href="{{ route('superadmin.activities', ['tenant'=>$tenant->id]) }}">Log aktivitas toko</a>
    @if($tenant->isActive())
    <details style="background:white;padding:10px 16px;border-radius:12px;font-size:13px;border:1px solid #d4eae2" @if($errors->has('reason') || $errors->has('password')) open @endif>
        <summary style="color:#0f6e56;cursor:pointer;font-weight:600">Masuk sebagai owner</summary>
        <form method="POST" action="{{ route('superadmin.support.start', $tenant) }}" style="display:grid;gap:10px;max-width:410px;margin-top:12px">
            @csrf
            <p>Akses baca selama 15 menit. Semua tab sesi ini akan beralih ke mode bantuan. Alasan akan dicatat.</p>
            <label>Alasan akses<input class="form-input" name="reason" minlength="5" maxlength="200" required value="{{ old('reason') }}"></label>
            <label>Password superadmin<input class="form-input" type="password" name="password" autocomplete="current-password" required></label>
            @if($errors->any())<p style="color:#be123c">{{ $errors->first() }}</p>@endif
            <button class="btn-primary">Mulai sesi bantuan</button>
        </form>
    </details>
    @endif
</div>

{{-- Status Bar --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;padding:20px;margin-bottom:16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
    <div style="display:flex;align-items:center;gap:14px;">
        <div style="width:48px;height:48px;background:#f0fdf6;border-radius:14px;display:flex;align-items:center;justify-content:center;">
            <span style="color:#0F6E56;font-size:18px;font-weight:700;">{{ strtoupper(substr($tenant->name,0,2)) }}</span>
        </div>
        <div>
            <p style="font-size:17px;font-weight:700;color:#0f172a;">{{ $tenant->name }}</p>
            <p style="font-size:12.5px;color:#64748b;font-family:monospace;">{{ $tenant->subdomain }}.tokaku.id</p>
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:13px;font-weight:500;padding:6px 14px;border-radius:99px;
            {{ $tenant->status==='active'?'background:#f0fdf4;color:#15803d;':($tenant->status==='trial'?'background:#fffbeb;color:#b45309;':'background:#fff1f2;color:#be123c;') }}">
            {{ ucfirst($tenant->status) }}
            @if($tenant->status==='trial' && $tenant->trial_ends_at)
                · {{ $tenant->trialLabel() }}
            @endif
        </span>
        <form method="POST" action="{{ route('superadmin.tenants.suspend', $tenant) }}">
            @csrf @method('PUT')
            <button type="submit" class="btn-secondary" onclick="return confirm('{{ $tenant->status==='suspended'?'Aktifkan':'Tangguhkan' }} tenant ini?')"
                style="{{ $tenant->status==='suspended'?'color:#15803d;border-color:#bbf7d2;':'color:#be123c;border-color:#fecdd3;' }}">
                {{ $tenant->status==='suspended' ? 'Aktifkan' : 'Tangguhkan' }}
            </button>
        </form>
    </div>
</div>

{{-- Panel approval untuk pendaftaran baru --}}
@if($tenant->status === 'pending')
<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:14px;padding:20px;margin-bottom:16px;">
    <p style="font-size:14px;font-weight:700;color:#92400e;margin-bottom:4px;">Pendaftaran Menunggu Persetujuan</p>
    <p style="font-size:13px;color:#78350f;margin-bottom:14px;">Tinjau data pendaftar, lalu setujui untuk memulai trial atau tolak.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:16px;">
        <div><p style="font-size:11px;color:#92400e;text-transform:uppercase;">Pendaftar</p><p style="font-size:13.5px;color:#0f172a;font-weight:500;">{{ $tenant->owner_name ?? '-' }}</p></div>
        <div><p style="font-size:11px;color:#92400e;text-transform:uppercase;">Email</p><p style="font-size:13.5px;color:#0f172a;">{{ $tenant->owner_email ?? '-' }}</p></div>
        <div><p style="font-size:11px;color:#92400e;text-transform:uppercase;">No. HP</p><p style="font-size:13.5px;color:#0f172a;">{{ $tenant->phone ?? '-' }}</p></div>
        <div><p style="font-size:11px;color:#92400e;text-transform:uppercase;">Jenis Usaha</p><p style="font-size:13.5px;color:#0f172a;">{{ $tenant->business_type ?? '-' }}</p></div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
        <form method="POST" action="{{ route('superadmin.tenants.approve', $tenant) }}" style="display:flex;gap:8px;align-items:flex-end;" onsubmit="return confirm('Setujui pendaftaran ini dan mulai trial?')">
            @csrf @method('PUT')
            <div>
                <label style="font-size:11px;color:#92400e;display:block;margin-bottom:3px;">Lama Trial (hari)</label>
                <input type="number" name="trial_days" value="14" min="1" max="365" class="form-input" style="width:120px;">
            </div>
            <button type="submit" class="btn-primary">Setujui &amp; Mulai Trial</button>
        </form>
        <form method="POST" action="{{ route('superadmin.tenants.reject', $tenant) }}" style="display:flex;gap:8px;align-items:flex-end;" onsubmit="return confirm('Tolak pendaftaran ini?')">
            @csrf @method('PUT')
            <div>
                <label style="font-size:11px;color:#92400e;display:block;margin-bottom:3px;">Alasan (opsional)</label>
                <input type="text" name="reject_reason" class="form-input" style="width:200px;" placeholder="mis. data tidak valid">
            </div>
            <button type="submit" class="btn-secondary" style="color:#be123c;border-color:#fecdd3;">Tolak</button>
        </form>
    </div>
</div>
@endif

{{-- Update Status --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;padding:20px;margin-bottom:16px;">
    <p style="font-size:13.5px;font-weight:600;color:#0f172a;margin-bottom:12px;">Ubah Status & Tanggal Trial</p>
    <form method="POST" action="{{ route('superadmin.tenants.status', $tenant) }}" style="display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;">
        @csrf @method('PUT')
        <div>
            <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Status</label>
            <select name="status" class="form-input" style="width:auto;cursor:pointer;">
                <option value="trial" {{ $tenant->status==='trial'?'selected':'' }}>Trial</option>
                <option value="active" {{ $tenant->status==='active'?'selected':'' }}>Aktif</option>
                <option value="suspended" {{ $tenant->status==='suspended'?'selected':'' }}>Suspended</option>
            </select>
        </div>
        <div>
            <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Trial Berakhir</label>
            <input type="date" name="trial_ends_at" value="{{ $tenant->trial_ends_at?->format('Y-m-d') }}" class="form-input" style="width:auto;">
        </div>
        <div>
            <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Atau Trial Berapa Hari</label>
            <input type="number" name="trial_days" min="1" max="365" class="form-input" style="width:150px;" placeholder="contoh: 3">
        </div>
        <button type="submit" class="btn-primary">Simpan</button>
    </form>
</div>

{{-- Info Langganan + Aksi Cepat Trial --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;padding:20px;margin-bottom:16px;">
    <p style="font-size:13.5px;font-weight:600;color:#0f172a;margin-bottom:12px;">Langganan</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px;">
        <div style="background:#f8fafc;border-radius:10px;padding:12px 14px;">
            <p style="font-size:11px;color:#64748b;text-transform:uppercase;">Terdaftar Sejak</p>
            <p style="font-size:14px;font-weight:600;color:#0f172a;margin-top:3px;">{{ $tenant->created_at->translatedFormat('d M Y') }}</p>
        </div>
        @if($tenant->approved_at)
        <div style="background:#f8fafc;border-radius:10px;padding:12px 14px;">
            <p style="font-size:11px;color:#64748b;text-transform:uppercase;">Disetujui</p>
            <p style="font-size:14px;font-weight:600;color:#0f172a;margin-top:3px;">{{ $tenant->approved_at->translatedFormat('d M Y') }}</p>
        </div>
        @endif
        <div style="background:#f8fafc;border-radius:10px;padding:12px 14px;">
            <p style="font-size:11px;color:#64748b;text-transform:uppercase;">{{ $tenant->status==='active' ? 'Aktif Hingga' : 'Trial Berakhir' }}</p>
            <p style="font-size:14px;font-weight:600;color:#0f172a;margin-top:3px;">{{ $tenant->trial_ends_at ? $tenant->trial_ends_at->translatedFormat('d M Y') : '—' }}
                @if($tenant->trial_ends_at)<span style="font-size:11px;color:#64748b;font-weight:400;">({{ $tenant->trialLabel() }})</span>@endif
            </p>
        </div>
        <div style="background:#f0fdf6;border-radius:10px;padding:12px 14px;">
            <p style="font-size:11px;color:#0F6E56;text-transform:uppercase;">Jumlah Langganan</p>
            <p style="font-size:14px;font-weight:700;color:#0F6E56;margin-top:3px;">{{ $paidCount }}x &middot; Rp {{ number_format($totalPaid,0,',','.') }}</p>
        </div>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;border-top:1px solid #f1f5f9;padding-top:14px;">
        <form method="POST" action="{{ route('superadmin.tenants.extend', $tenant) }}" style="display:flex;gap:8px;align-items:flex-end;">
            @csrf @method('PUT')
            <div>
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Perpanjang Trial (hari)</label>
                <input type="number" name="days" value="7" min="1" max="365" class="form-input" style="width:130px;">
            </div>
            <button type="submit" class="btn-secondary" style="color:#0F6E56;border-color:#bbf7d2;">Perpanjang</button>
        </form>
        @if($tenant->status==='trial')
        <form method="POST" action="{{ route('superadmin.tenants.stop-trial', $tenant) }}" onsubmit="return confirm('Hentikan trial sekarang? User tidak akan bisa login.')">
            @csrf @method('PUT')
            <button type="submit" class="btn-secondary" style="color:#be123c;border-color:#fecdd3;">Hentikan Trial</button>
        </form>
        @endif
    </div>
</div>

{{-- Edit Data Tenant --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;padding:20px;margin-bottom:16px;">
    <p style="font-size:13.5px;font-weight:600;color:#0f172a;margin-bottom:12px;">Edit Data Toko</p>
    <form method="POST" action="{{ route('superadmin.tenants.update', $tenant) }}">
        @csrf @method('PUT')
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
            <div>
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Nama Toko *</label>
                <input type="text" name="name" value="{{ old('name', $tenant->name) }}" required class="form-input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Nama Owner</label>
                <input type="text" name="owner_name" value="{{ old('owner_name', $tenant->owner_name) }}" class="form-input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Nomor HP</label>
                <input type="text" name="phone" value="{{ old('phone', $tenant->phone) }}" class="form-input">
            </div>
            <div>
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Jenis Usaha</label>
                <input type="text" name="business_type" value="{{ old('business_type', $tenant->business_type) }}" class="form-input">
            </div>
            <div style="grid-column:1/-1;">
                <label style="display:block;font-size:12px;font-weight:500;color:#64748b;margin-bottom:4px;">Alamat</label>
                <textarea name="address" rows="2" class="form-input">{{ old('address', $tenant->address) }}</textarea>
            </div>
        </div>
        <button type="submit" class="btn-primary" style="margin-top:14px;">Simpan Perubahan</button>
    </form>
</div>

{{-- Stats --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin-bottom:16px;">
    @foreach([
        ['Total Transaksi',$tenant->transactions_count,'transaksi'],
        ['Total Revenue','Rp '.number_format($tenant->transactions_sum_total??0,0,',','.'),'semua waktu'],
        ['Total Produk',$tenant->products_count,'produk'],
        ['Total User',$tenant->users_count,'user aktif'],
    ] as [$lbl,$val,$sub])
    <div style="background:#fff;border-radius:12px;border:1px solid #f1f5f9;padding:16px;">
        <p style="font-size:11.5px;font-weight:500;color:#64748b;margin-bottom:6px;">{{ $lbl }}</p>
        <p style="font-size:18px;font-weight:700;color:#0f172a;">{{ $val }}</p>
        <p style="font-size:11px;color:#94a3b8;margin-top:3px;">{{ $sub }}</p>
    </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">

    {{-- Users --}}
    <div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;">
            <p style="font-size:13.5px;font-weight:600;color:#0f172a;">Tim Toko ({{ $users->count() }})</p>
        </div>
        @foreach($users as $u)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f8fafc;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:32px;height:32px;background:#f0fdf6;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <span style="color:#0F6E56;font-size:11px;font-weight:700;">{{ strtoupper(substr($u->name,0,2)) }}</span>
                </div>
                <div>
                    <p style="font-size:13px;font-weight:500;color:#0f172a;">{{ $u->name }}</p>
                    <p style="font-size:12px;color:#94a3b8;">{{ $u->email }}</p>
                </div>
            </div>
            <span style="font-size:11.5px;font-weight:500;padding:3px 9px;border-radius:99px;
                {{ $u->role==='owner'?'background:#f0fdf4;color:#15803d;':($u->role==='admin'?'background:#eff6ff;color:#1d4ed8;':'background:#f8fafc;color:#64748b;') }}">
                {{ ucfirst($u->role) }}
            </span>
        </div>
        @endforeach
    </div>

    {{-- Revenue Bulanan --}}
    <div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;">
            <p style="font-size:13.5px;font-weight:600;color:#0f172a;">Revenue per Bulan</p>
        </div>
        @forelse($monthlyRevenue as $m)
        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f8fafc;">
            <div>
                <p style="font-size:13px;font-weight:500;color:#0f172a;">{{ \Carbon\Carbon::parse($m->month.'-01')->format('F Y') }}</p>
                <p style="font-size:12px;color:#94a3b8;">{{ $m->count }} transaksi</p>
            </div>
            <p style="font-size:13.5px;font-weight:700;color:#0F6E56;">Rp {{ number_format($m->total,0,',','.') }}</p>
        </div>
        @empty
        <div style="padding:30px;text-align:center;color:#94a3b8;font-size:13.5px;">Belum ada transaksi.</div>
        @endforelse
    </div>
</div>

{{-- Produk Terlaris --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;overflow:hidden;margin-bottom:16px;">
    <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;">
        <p style="font-size:13.5px;font-weight:600;color:#0f172a;">Produk Terlaris</p>
    </div>
    @forelse($topProducts as $i => $p)
    <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 18px;border-bottom:1px solid #f8fafc;">
        <div style="display:flex;align-items:center;gap:10px;">
            <div style="width:24px;height:24px;background:#f0fdf6;border-radius:6px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <span style="font-size:11px;font-weight:700;color:#0F6E56;">{{ $i+1 }}</span>
            </div>
            <p style="font-size:13px;font-weight:500;color:#0f172a;">{{ $p->product_name }}</p>
        </div>
        <div style="text-align:right;">
            <p style="font-size:13px;font-weight:700;color:#0f172a;">{{ number_format($p->total_qty) }} pcs</p>
            <p style="font-size:11.5px;color:#64748b;">Rp {{ number_format($p->total_revenue,0,',','.') }}</p>
        </div>
    </div>
    @empty
    <div style="padding:30px;text-align:center;color:#94a3b8;font-size:13.5px;">Belum ada data produk.</div>
    @endforelse
</div>

{{-- Transaksi Terbaru --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;overflow:hidden;">
    <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;">
        <p style="font-size:13.5px;font-weight:600;color:#0f172a;">Transaksi Terbaru</p>
    </div>
    <div class="table-responsive overflow-x-auto">
        <table style="width:100%;border-collapse:collapse;min-width:400px;">
            <thead><tr style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
                <th style="text-align:left;font-size:11px;font-weight:600;color:#64748b;padding:10px 16px;text-transform:uppercase;">Invoice</th>
                <th style="text-align:left;font-size:11px;font-weight:600;color:#64748b;padding:10px 16px;text-transform:uppercase;">Kasir</th>
                <th style="text-align:left;font-size:11px;font-weight:600;color:#64748b;padding:10px 16px;text-transform:uppercase;">Metode</th>
                <th style="text-align:right;font-size:11px;font-weight:600;color:#64748b;padding:10px 16px;text-transform:uppercase;">Total</th>
                <th style="text-align:left;font-size:11px;font-weight:600;color:#64748b;padding:10px 16px;text-transform:uppercase;">Waktu</th>
            </tr></thead>
            <tbody>
            @forelse($recentTransactions as $t)
            <tr style="border-bottom:1px solid #f8fafc;">
                <td data-label="Invoice" style="padding:11px 16px;font-size:13px;font-weight:500;color:#0f172a;">{{ $t->invoice_no }}</td>
                <td data-label="Kasir" style="padding:11px 16px;font-size:13px;color:#374151;">{{ $t->user->name }}</td>
                <td data-label="Metode" style="padding:11px 16px;">
                    <span style="font-size:11.5px;font-weight:500;padding:3px 8px;border-radius:99px;{{ $t->payment_method==='cash'?'background:#f0fdf4;color:#15803d;':($t->payment_method==='qris'?'background:#eff6ff;color:#1d4ed8;':'background:#f5f3ff;color:#6d28d9;') }}">{{ strtoupper($t->payment_method) }}</span>
                </td>
                <td data-label="Total" style="padding:11px 16px;text-align:right;font-size:13px;font-weight:700;color:#0f172a;">Rp {{ number_format($t->total,0,',','.') }}</td>
                <td data-label="Waktu" style="padding:11px 16px;font-size:12.5px;color:#64748b;">{{ $t->created_at->format('d M Y, H:i') }}</td>
            </tr>
            @empty
            <tr><td data-empty colspan="5" style="padding:40px;text-align:center;color:#94a3b8;font-size:13.5px;">Belum ada transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Riwayat Pembayaran --}}
<div style="background:#fff;border-radius:14px;border:1px solid #f1f5f9;overflow:hidden;margin-bottom:16px;">
    <div style="padding:14px 18px;border-bottom:1px solid #f8fafc;"><p style="font-size:13.5px;font-weight:600;color:#0f172a;">Riwayat Pembayaran ({{ $invoices->count() }})</p></div>
    <div class="table-responsive overflow-x-auto">
        <table style="width:100%;border-collapse:collapse;min-width:620px;">
            <thead><tr style="background:#f8fafc;border-bottom:1px solid #f1f5f9;">
                @foreach(['Invoice','Tanggal','Paket','Nominal','Status','Bukti'] as $h)
                <th style="text-align:left;font-size:11px;font-weight:600;color:#64748b;padding:10px 14px;text-transform:uppercase;">{{ $h }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($invoices as $inv)
                @php
                    $sc = match($inv->status){
                        'paid'=>['#f0fdf6','#15803d'], 'waiting_confirmation'=>['#eff6ff','#1d4ed8'],
                        'rejected'=>['#fef2f2','#be123c'], 'expired'=>['#f8fafc','#64748b'], default=>['#fffbeb','#92400e'],
                    };
                @endphp
                <tr style="border-bottom:1px solid #f8fafc;">
                    <td data-label="Invoice" style="padding:11px 14px;font-size:12.5px;font-weight:500;color:#0f172a;">{{ $inv->invoice_no }}</td>
                    <td data-label="Tanggal" style="padding:11px 14px;font-size:12.5px;color:#374151;">{{ $inv->created_at->format('d M Y') }}</td>
                    <td data-label="Paket" style="padding:11px 14px;font-size:12.5px;color:#374151;">{{ $inv->plan->name ?? ($inv->duration_months.' bln') }}</td>
                    <td data-label="Nominal" style="padding:11px 14px;font-size:13px;font-weight:600;color:#0F6E56;">Rp {{ number_format($inv->total_amount,0,',','.') }}</td>
                    <td data-label="Status" style="padding:11px 14px;"><span style="font-size:11.5px;font-weight:500;padding:3px 10px;border-radius:99px;background:{{ $sc[0] }};color:{{ $sc[1] }};">{{ $inv->statusLabel() }}</span></td>
                    <td data-label="Bukti" style="padding:11px 14px;">@if($inv->proof_path)<a href="{{ Storage::url($inv->proof_path) }}" target="_blank" style="font-size:12px;color:#0F6E56;font-weight:600;text-decoration:none;">Lihat →</a>@else<span style="font-size:12px;color:#94a3b8;">—</span>@endif</td>
                </tr>
                @empty
                <tr><td data-empty colspan="6" style="padding:40px;text-align:center;color:#94a3b8;font-size:13px;">Belum ada pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
