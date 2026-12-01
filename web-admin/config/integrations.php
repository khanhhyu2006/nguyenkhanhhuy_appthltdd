<?php

return [
    'ca_bundle' => env('BILLTRACK_CA_BUNDLE'),
    'deliver_notices' => env('BILLTRACK_DELIVER_NOTICES', false),
    'gemini_key' => env('GEMINI_API_KEY'),
    'gemini_model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    'mailgun_signing_key' => env('MAILGUN_WEBHOOK_SIGNING_KEY'),
    'inbound_domain' => env('BILLTRACK_INBOUND_DOMAIN'),
    'telegram_token' => env('TELEGRAM_BOT_TOKEN'),
    'exchange_sync' => env('BILLTRACK_EXCHANGE_SYNC', false),
];
