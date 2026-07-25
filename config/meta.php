<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Meta App Credentials
    |--------------------------------------------------------------------------
    | Found in Meta App Dashboard > Settings > Basic.
    | The app secret is used to validate the X-Hub-Signature-256 header
    | that Meta sends with every webhook request.
    */
    'app_id' => env('META_APP_ID'),
    'app_secret' => env('META_APP_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Verify Token
    |--------------------------------------------------------------------------
    | Arbitrary string you choose. Meta echoes it back during the GET
    | verification handshake so you can confirm the request is legitimate.
    */
    'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Graph API
    |--------------------------------------------------------------------------
    */
    'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
    'graph_base_url' => 'https://graph.facebook.com',

    /*
    |--------------------------------------------------------------------------
    | Attachment storage
    |--------------------------------------------------------------------------
    | Meta's CDN URLs for message attachments expire after a few hours,
    | so we re-download them into our own disk asynchronously.
    */
    'attachments_disk' => env('META_ATTACHMENTS_DISK', 'public'),
    'attachments_path' => 'meta-messages',
];
