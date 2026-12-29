<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\MessageTemplates;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    public function history(Request $request)
    {
        $filter = $request->validate([
            'q' => 'nullable|string|max:120', 'channel' => 'nullable|in:email,whatsapp',
            'state' => 'nullable|in:sent,failed,waiting,cancelled',
        ]);
        $query = DB::table('notification_outbox')
            ->when($filter['channel'] ?? null, fn ($q, $channel) => $q->where('channel', $channel))
            ->when($filter['q'] ?? null, fn ($q, $text) => $q->where(fn ($sub) => $sub->where('recipient', 'like', "%$text%")->orWhere('subject', 'like', "%$text%")));
        $status = "CASE WHEN cancelled_at IS NOT NULL THEN 'cancelled' WHEN sent_at IS NOT NULL THEN 'sent'
            WHEN attempts > 0 OR last_error IS NOT NULL THEN 'failed' ELSE 'waiting' END";
        $counts = (clone $query)->selectRaw("$status AS delivery_state, COUNT(*) AS n")->groupBy('delivery_state')->pluck('n', 'delivery_state');
        $items = $query->selectRaw("*, $status AS delivery_state")
            ->when($filter['state'] ?? null, fn ($q, $state) => $q->whereRaw("($status) = ?", [$state]))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('superadmin.ops.messages', compact('items', 'counts'));
    }

    public function retry(int $id)
    {
        $lock = Cache::lock('business-notifications', 600);
        if (! $lock->get()) {
            return back()->with('error', 'Pengiriman sedang berjalan. Muat ulang riwayat sebelum mencoba lagi.');
        }
        try {
            $item = DB::table('notification_outbox')->find($id);
            abort_unless($item, 404);
            if (! config('notifications.enabled') || ($item->channel === 'whatsapp' && ! config('notifications.whatsapp_enabled'))) {
                return back()->with('error', 'Kanal pengiriman otomatis sedang nonaktif.');
            }
            if ($item->cancelled_at || ($item->sent_at && $item->reminder_days !== null)) {
                return back()->with('error', 'Pesan ini tidak dapat dikirim ulang.');
            }

            if ($item->sent_at) {
                if (request('mode') !== 'copy' || ! Cache::add("resend:$id", true, 60)) {
                    return back()->with('error', 'Periksa riwayat sebelum mengirim salinan lain.');
                }
                DB::table('notification_outbox')->insert([
                    'dedup_key' => hash('sha256', 'copy:'.$id.':'.Str::uuid()),
                    'channel' => $item->channel, 'recipient' => $item->recipient,
                    'subject' => $item->subject, 'body' => $item->body,
                    'available_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            } elseif ($item->attempts && request('mode') === 'retry') {
                DB::table('notification_outbox')->where('id', $id)->update([
                    'attempts' => 0, 'last_error' => null, 'available_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                return back()->with('error', 'Status sudah berubah. Muat ulang halaman.');
            }

            return back()->with('success', 'Pesan masuk antrean cron berikutnya.');
        } finally {
            $lock->release();
        }
    }

    public function templates(Request $request)
    {
        $choices = MessageTemplates::choices();
        $key = $request->query('key', array_key_first($choices));
        abort_unless(is_string($key) && isset($choices[$key]), 404);
        $template = DB::table('message_templates')->where('event_channel', $key)->first();
        $variables = MessageTemplates::variables($key);

        return view('superadmin.ops.templates', compact('choices', 'key', 'template', 'variables'));
    }

    public function save(Request $request, string $key)
    {
        abort_unless(isset(MessageTemplates::choices()[$key]), 404);
        $data = $request->validate(['subject' => ['required', 'string', 'max:140', 'not_regex:/[\r\n]/'],
            'body' => 'required|string|max:2500']);
        $vars = MessageTemplates::variables($key);
        unset($vars['pesan']);
        foreach ($data as $field => $text) {
            $rest = MessageTemplates::render($text, $vars + ($field === 'body' ? ['pesan' => ''] : []));
            if (strpbrk($rest, '{}') !== false || substr_count($text, '{pesan}') > 1) {
                return back()->withInput()->withErrors([$field => 'Gunakan variabel yang tersedia. {pesan} hanya boleh sekali di bagian isi.']);
            }
        }
        DB::table('message_templates')->upsert([['event_channel' => $key, ...$data, 'created_at' => now(), 'updated_at' => now()]],
            ['event_channel'], ['subject', 'body', 'updated_at']);

        return redirect()->route('superadmin.templates', compact('key'))->with('success', 'Template disimpan untuk pesan baru.');
    }

    public function reset(string $key)
    {
        abort_unless(isset(MessageTemplates::choices()[$key]), 404);
        DB::table('message_templates')->where('event_channel', $key)->delete();

        return back()->with('success', 'Template bawaan dipulihkan.');
    }
}
