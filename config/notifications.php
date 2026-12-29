<?php

return [
    'enabled' => env('TOKAKU_NOTIFICATIONS_ENABLED', false),
    'admin_email' => env('TOKAKU_NOTIFY_ADMIN_EMAIL'),
    'admin_phone' => env('TOKAKU_NOTIFY_ADMIN_PHONE'),
    'whatsapp_enabled' => env('TOKAKU_WHATSAPP_ENABLED', false),
    'gateway_url' => env('TOKAKU_WHATSAPP_URL'),
    'gateway_token' => env('TOKAKU_WHATSAPP_TOKEN'),
];
