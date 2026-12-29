<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\BusinessNotifications;
use App\Services\MessageTemplates;
use App\Services\WhatsAppGateway;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationController extends Controller
{
    public function index(): Response
    {
        return response()->view('superadmin.notifications', [
            'smtp' => config('mail.default') === 'smtp',
        ])->header('Cache-Control', 'private, no-store')
            ->header('Content-Security-Policy', "frame-ancestors 'none'; script-src 'self' 'unsafe-inline'; connect-src 'self'");
    }

    private function result(string $message, int $code = 200): JsonResponse
    {
        return response()->json(compact('message'), $code)->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, WhatsAppGateway $gateway): JsonResponse
    {
        return $this->connection($gateway, $request->boolean('qr'), false);
    }

    public function relink(WhatsAppGateway $gateway): JsonResponse
    {
        return $this->connection($gateway, false, true);
    }

    private function connection(WhatsAppGateway $gateway, bool $qr, bool $relink): JsonResponse
    {
        if (! $gateway->configured()) {
            return $this->result('URL atau token gateway belum diatur.', 503);
        }
        try {
            $response = $relink ? $gateway->relink() : $gateway->status($qr);
        } catch (Throwable) {
            return $this->result('Gateway tidak dapat dijangkau. Periksa koneksi dan aplikasi Node.js.', 503);
        }

        if ($response->status() === 401) {
            return $this->result('Token ditolak. Periksa kecocokan token Laravel dan gateway.', 502);
        }
        if ($response->status() === 404 && ($qr || $relink)) {
            return $this->result('Perbarui app.cjs di hosting agar fitur QR tersedia.', 502);
        }
        $status = $response->json('status');
        if ((! $response->successful() && ! ($relink && $response->status() === 409))
            || ! in_array($status, ['starting', 'connecting', 'connected', 'pairing', 'logged_out',
                'disconnected', 'connection_failed', 'stopping'], true)) {
            return $this->result('Status WhatsApp belum tersedia. Coba periksa lagi.', 502);
        }

        $data = ['status' => $status];
        if ($qr && $status === 'pairing') {
            $rows = $response->json('rows');
            if (! is_array($rows) || ! array_is_list($rows) || count($rows) < 21 || count($rows) > 177) {
                return $this->result('Kode QR belum tersedia.', 502);
            }
            foreach ($rows as $row) {
                if (! is_string($row) || strlen($row) !== count($rows) || ! preg_match('/^[01]+$/D', $row)) {
                    return $this->result('Kode QR tidak valid.', 502);
                }
            }
            $data['rows'] = $rows;
        }

        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }

    public function email(Request $request, BusinessNotifications $notifications): JsonResponse
    {
        $input = $request->validate(['email' => 'required|string|max:254|email:rfc', 'template' => 'required|in:admin,customer']);
        if (config('mail.default') !== 'smtp') {
            return $this->result('Pilih SMTP di konfigurasi email untuk mengirim tes.', 422);
        }

        $admin = $input['template'] === 'admin';
        $time = now()->format('d-m-Y H:i:s');
        $details = $notifications->registrationEmail(new Tenant([
            'name' => 'Toko Contoh', 'owner_name' => 'Rani', 'owner_email' => 'rani@example.com',
            'phone' => '08xx xxxx xxxx',
        ]), $admin);
        [$title, , $details] = MessageTemplates::apply($admin ? 'trial-request' : 'trial-received', 'email',
            $admin ? 'Request trial baru' : 'Request trial diterima', $details['intro'], $details);
        $details['test'] = true;

        try {
            config(['mail.mailers.smtp.timeout' => 15]);
            $sent = Mail::send(['html' => 'emails.business', 'raw' => "[Tes] $title • $time\nIni hanya contoh. Tidak ada pendaftaran baru."],
                $details, fn ($mail) => $mail->to($input['email'])->subject("[Tes] $title • $time"));
            if (! $sent) {
                return $this->result('Pengiriman email dibatalkan.', 502);
            }
        } catch (Throwable) {
            return $this->result('Pengiriman belum terkonfirmasi. Periksa kotak masuk dan konfigurasi SMTP.', 502);
        }

        return $this->result('Server SMTP menerima email tes. Periksa kotak masuk dan spam.');
    }

    public function whatsapp(Request $request, WhatsAppGateway $gateway): JsonResponse
    {
        $input = $request->validate(['phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9][0-9 ()-]*$/D']]);
        $phone = preg_replace('/\D/', '', $input['phone']);
        $phone = preg_replace('/^0/', '62', $phone);
        if (! preg_match('/^[1-9]\d{7,14}$/D', $phone)) {
            return $this->result('Periksa nomor WhatsApp tujuan.', 422);
        }
        if (! $gateway->configured()) {
            return $this->result('URL atau token gateway belum diatur.', 503);
        }
        try {
            $gateway->send(bin2hex(random_bytes(32)), $phone,
                "*Tokaku*\n\nIni pesan uji WhatsApp dari Super Admin Tokaku.\nWaktu tes: ".now()->format('d-m-Y H:i:s'));
        } catch (RequestException $error) {
            if ($error->response->status() === 401) {
                return $this->result('Token gateway ditolak.', 502);
            }
            if ($error->response->json('error') === 'WhatsApp disconnected') {
                return $this->result('WhatsApp terputus. Periksa koneksi perangkat.', 503);
            }

            return $this->result('Gateway belum mengonfirmasi pengiriman. Periksa WhatsApp tujuan sebelum mencoba lagi.', 502);
        } catch (Throwable) {
            return $this->result('Pengiriman belum terkonfirmasi. Periksa WhatsApp tujuan sebelum mencoba lagi.', 502);
        }

        return $this->result('Gateway menerima pesan tes. Periksa WhatsApp tujuan.');
    }
}
