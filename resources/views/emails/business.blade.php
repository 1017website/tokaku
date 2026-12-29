@php
    $brand = $appSettings['app_name'] ?: 'Tokaku';
    $logo = $appSettings['app_logo_full'] ?? '';
    $admin = $admin ?? false;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        @media only screen and (max-width: 520px) {
            .outer { padding: 12px 6px !important; }
            .pad { padding-left: 20px !important; padding-right: 20px !important; }
            .headline { font-size: 26px !important; line-height: 32px !important; }
            .label, .value { display: block !important; width: auto !important; text-align: left !important; }
            .label { padding-bottom: 3px !important; }
            .value { padding-top: 0 !important; border-top: none !important; }
            .button { width: 100% !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f2f6f4;color:#0d1f1a;font-family:Arial,Helvetica,sans-serif">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">{{ $title }}. {{ $intro }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f6f4">
<tr><td class="outer" align="center" style="padding:32px 12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#ffffff;border:1px solid #d4eae2;border-radius:18px;overflow:hidden;table-layout:fixed">
        <tr><td class="pad" style="padding:24px 36px">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                <tr><td style="font-size:25px;font-weight:bold;color:#0f6e56">
                    @if (preg_match('~^app-logos/[a-zA-Z0-9_-]+\.(png|jpe?g|webp)$~i', $logo) && is_file(storage_path('app/public/'.$logo)))
                        <img src="{{ $message->embed(storage_path('app/public/'.$logo)) }}" width="116" alt="{{ $brand }}" style="display:block;height:auto;border:0;color:#0f6e56">
                    @else
                        {{ $brand }}
                    @endif
                </td><td align="right" style="font-size:12px;color:#44665a">{{ $admin ? 'Panel admin' : 'Akun Anda' }}</td></tr>
            </table>
        </td></tr>
        <tr><td class="pad" bgcolor="{{ $admin ? '#085041' : '#e8f5f0' }}" style="padding:30px 36px;color:{{ $admin ? '#ffffff' : '#085041' }}">
            <div style="font-size:11px;letter-spacing:1.7px;font-weight:bold;line-height:18px;color:{{ $admin ? '#a6ebcf' : '#0f6e56' }}">{{ !empty($test) ? 'EMAIL UJI · DATA CONTOH' : ($admin ? 'PERLU DITINJAU' : (isset($rows['No. tagihan']) ? 'PEMBAYARAN' : 'MASA UJI COBA')) }}</div>
            <h1 class="headline" style="margin:8px 0 0;font-size:31px;line-height:38px;letter-spacing:-0.8px;overflow-wrap:anywhere">{{ $title }}</h1>
        </td></tr>
        <tr><td class="pad" style="padding:28px 36px 32px;font-size:16px;line-height:25px;color:#2e4840;overflow-wrap:anywhere">
            @unless ($admin)
                <p style="margin:0 0 8px;font-weight:bold;color:#0d1f1a">Halo{{ empty($owner) ? '' : ', '.$owner }}!</p>
            @endunless
            <p style="margin:0 0 20px">{!! nl2br(e($intro)) !!}</p>
            <table width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;border:1px solid #d4eae2;border-radius:12px;background:#f8fbfa">
                @foreach ($rows as $label => $value)
                    @php($line = $loop->first ? 'none' : '1px solid #d4eae2')
                    <tr>
                        <th scope="row" class="label" align="left" width="30%" style="border-top:{{ $line }};padding:13px 16px;color:#49695e;font-size:14px;line-height:20px;font-weight:normal">{{ $label }}</th>
                        <td class="value" align="right" style="border-top:{{ $line }};padding:13px 16px;font-size:15px;line-height:20px;font-weight:bold;color:#0d1f1a;word-wrap:break-word;overflow-wrap:anywhere">{{ $value ?? '—' }}</td>
                    </tr>
                @endforeach
            </table>
            @if (!empty($hint))
                <p style="margin:20px 0 0;font-size:15px;line-height:23px">{!! nl2br(e($hint)) !!}</p>
            @endif
            @isset ($action)
                <table role="presentation" class="button" cellpadding="0" cellspacing="0" style="margin-top:24px">
                    <tr><td align="center" bgcolor="#0f6e56" style="border-radius:9px;mso-padding-alt:14px 24px">
                        <a href="{{ $url }}" style="display:block;padding:14px 24px;color:#ffffff;text-decoration:none;font-size:15px;font-weight:bold;line-height:20px">{{ $action }} &nbsp;→</a>
                    </td></tr>
                </table>
            @endisset
        </td></tr>
        <tr><td class="pad" style="border-top:1px solid #e1eee9;padding:19px 36px;color:#567268;font-size:13px;line-height:20px">
            <strong style="color:#0f6e56">{{ $brand }}</strong> &nbsp;·&nbsp; Toko kamu, lebih mudah.
            <br>Email ini dikirim otomatis oleh {{ $brand }}.
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
