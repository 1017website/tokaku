<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PaymentInvoice;
use App\Models\PricingPlan;
use App\Models\Tenant;
use App\Services\ActivityLog;
use App\Services\WhatsAppGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function business()
    {
        $first = today()->startOfMonth()->subMonths(5);
        $paid = PaymentInvoice::where('status', 'paid');
        $income = (clone $paid)->where('confirmed_at', '>=', $first)
            ->selectRaw('DATE(confirmed_at) AS day, SUM(base_amount) AS amount, COUNT(*) AS n')
            ->groupBy('day')->get()->groupBy(fn ($r) => substr($r->day, 0, 7));
        $growth = Tenant::where('created_at', '>=', $first)->selectRaw('DATE(created_at) AS day, COUNT(*) AS n')
            ->groupBy('day')->get()->groupBy(fn ($r) => substr($r->day, 0, 7));
        $months = collect(range(0, 5))->map(function ($i) use ($first, $income, $growth) {
            $date = $first->copy()->addMonths($i);
            $key = $date->format('Y-m');
            $receipts = $income->get($key, collect());

            return [
                'label' => $date->locale('id')->translatedFormat('M Y'),
                'amount' => $receipts->sum('amount'), 'paid' => $receipts->sum('n'),
                'new' => $growth->get($key, collect())->sum('n'),
            ];
        });
        $trials = Tenant::whereNotNull('approved_at');
        $approved = (clone $trials)->count();
        $converted = $trials->whereHas('invoices', fn ($q) => $q->where('status', 'paid')
            ->whereColumn('confirmed_at', '>=', 'tenants.approved_at'))->count();
        $customers = Tenant::whereHas('invoices', fn ($q) => $q->where('status', 'paid'));
        $paidCount = (clone $customers)->count();
        $start = today()->startOfMonth();
        $opening = (clone $customers)->where('trial_ends_at', '>=', $start)
            ->whereHas('invoices', fn ($q) => $q->where('status', 'paid')->where('confirmed_at', '<', $start));
        $openingCount = (clone $opening)->count();
        $lost = $opening->where('trial_ends_at', '<=', now())->count();
        $lapsed = $customers->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', now())
            ->orderByDesc('trial_ends_at')->paginate(10);

        return view('superadmin.ops.business', compact('months', 'approved', 'converted', 'paidCount', 'lapsed', 'openingCount', 'lost'));
    }

    public function features()
    {
        return view('superadmin.ops.features', [
            'plans' => PricingPlan::ordered()->get(), 'modules' => PricingPlan::MODULES,
        ]);
    }

    public function saveFeatures(Request $request, PricingPlan $plan)
    {
        $data = $request->validate(['modules' => 'required|array|min:1',
            'modules.*' => ['string', 'distinct', Rule::in(array_keys(PricingPlan::MODULES))]]);
        $plan->enabled_modules = array_values($data['modules']);
        $plan->save();

        return back()->with('success', 'Akses paket '.$plan->name.' diperbarui.');
    }

    public function activities(Request $request)
    {
        $filter = $request->validate(['q' => 'nullable|string|max:120', 'tenant' => 'nullable|integer',
            'result' => 'nullable|in:berhasil,gagal', 'date' => 'nullable|date_format:Y-m-d']);
        $activities = DB::table('admin_activities as a')->leftJoin('tenants as t', 'a.tenant_id', '=', 't.id')
            ->select('a.*', 't.name as store')
            ->when($filter['q'] ?? null, fn ($q, $value) => $q->where(fn ($sub) => $sub
                ->where('actor', 'like', "%$value%")->orWhere('action', 'like', "%$value%")
                ->orWhereIn('action', array_keys(array_filter(ActivityLog::LABELS, fn ($label) => mb_stripos($label, $value) !== false)))
                ->orWhere('target', 'like', "%$value%")->orWhere('t.name', 'like', "%$value%")))
            ->when($filter['tenant'] ?? null, fn ($q, $id) => $q->where('a.tenant_id', $id))
            ->when($filter['result'] ?? null, fn ($q, $value) => $q->where('result', $value))
            ->when($filter['date'] ?? null, fn ($q, $date) => $q->whereDate('a.created_at', $date))
            ->orderByDesc('a.id')->paginate(25)->withQueryString();

        return view('superadmin.ops.activities', compact('activities'));
    }

    public function announcements(Request $request)
    {
        $request->validate(['edit' => 'nullable|integer']);
        $edit = $request->filled('edit') ? DB::table('announcements')->find($request->integer('edit')) : null;
        $items = DB::table('announcements')->orderByDesc('id')->paginate(10);

        return view('superadmin.ops.announcements', compact('items', 'edit'));
    }

    public function publish(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'title' => 'required|string|max:120', 'body' => 'required|string|max:2000',
            'audience' => 'required|in:all,trial,active', 'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after:starts_at', 'published' => 'nullable|boolean',
        ]);
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = $request->filled($field) ? $request->date($field)->setTimezone(config('app.timezone')) : null;
        }
        $data['published'] = $request->boolean('published');
        $data['updated_at'] = now();
        if ($id) {
            abort_unless(DB::table('announcements')->where('id', $id)->exists(), 404);
            DB::table('announcements')->where('id', $id)->update($data);
        } else {
            DB::table('announcements')->insert($data + ['created_at' => now()]);
        }

        return redirect()->route('superadmin.announcements')->with('success', 'Pengumuman disimpan.');
    }

    public function remove(int $id)
    {
        DB::table('announcements')->delete($id);

        return redirect()->route('superadmin.announcements')->with('success', 'Pengumuman dihapus.');
    }

    public function monitor(WhatsAppGateway $gateway)
    {
        $database = false;
        $backlog = $failed = $lastEmail = null;
        try {
            DB::select('SELECT 1');
            $database = true;
            $pending = DB::table('notification_outbox')->whereNull('sent_at')->whereNull('cancelled_at');
            $backlog = (clone $pending)->count();
            $failed = $pending->where('attempts', '>', 0)->count();
            $lastEmail = DB::table('notification_outbox')->where('channel', 'email')->max('sent_at');
        } catch (\Throwable) {
            $database = false;
        }
        $free = function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;
        $total = function_exists('disk_total_space') ? @disk_total_space(storage_path()) : false;
        $writable = is_writable(storage_path('app')) && is_writable(storage_path('logs'));
        $last = Cache::get('notifications.last_run');
        $smtp = Cache::get('notifications.smtp_probe');
        $wa = 'Belum diatur';
        if ($gateway->configured()) {
            try {
                $response = $gateway->status();
                $wa = match (true) {
                    $response->status() === 401 => 'Token ditolak',
                    ! $response->successful() => 'HTTP '.$response->status(),
                    $response->json('connected') === true => 'Terhubung',
                    $response->json('status') === 'pairing' => 'Perlu pemindaian QR',
                    default => 'Belum terhubung',
                };
            } catch (\Throwable) {
                $wa = 'Tidak terjangkau';
            }
        }

        return response()->view('superadmin.ops.monitor', compact('database', 'backlog', 'failed', 'lastEmail',
            'free', 'total', 'writable', 'last', 'smtp', 'wa'))->header('Cache-Control', 'private, no-store');
    }

    public function smtp()
    {
        $ok = false;
        if (config('mail.default') === 'smtp') {
            try {
                config(['mail.mailers.smtp.timeout' => 8]);
                $transport = Mail::mailer()->getSymfonyTransport();
                $transport->start();
                $transport->stop();
                $ok = true;
            } catch (\Throwable) {
                $ok = false;
            }
        }
        Cache::put('notifications.smtp_probe', ['ok' => $ok, 'at' => now()->format('d/m/Y H:i')], now()->addDay());

        return back()->with($ok ? 'success' : 'error', $ok ? 'Koneksi SMTP berhasil. Tidak ada email dikirim.' : 'Periksa konfigurasi atau koneksi SMTP.');
    }
}
