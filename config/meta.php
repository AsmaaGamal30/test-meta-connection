<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Meta App Credentials
    |--------------------------------------------------------------------------
    */
    'app_id' => env('META_APP_ID'),
    'app_secret' => env('META_APP_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Verify Token
    |--------------------------------------------------------------------------
    */
    'webhook_verify_token' => env('META_WEBHOOK_VERIFY_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Graph API
    |--------------------------------------------------------------------------
    */
    'graph_version' => env('META_GRAPH_VERSION', 'v21.0'),
    'graph_base_url' => 'https://graph.facebook.com',
    'oauth_dialog_url' => 'https://www.facebook.com',

    /*
    |--------------------------------------------------------------------------
    | OAuth (Page/IG connection flow)
    |--------------------------------------------------------------------------
    */
    'redirect_uri' => env('META_REDIRECT_URI'),

    'scopes' => [
        'pages_show_list',
        'pages_messaging',
        'pages_manage_metadata',
        'instagram_basic',
        'instagram_manage_messages',
        'business_management',
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Subscriptions
    |--------------------------------------------------------------------------
    |
    | Fields the app subscribes to on each connected Page. Instagram messaging
    | is delivered through the Page linked to the Instagram business account,
    | so a single Page subscription covers both platforms.
    |
    */

    'page_subscribed_fields' => [
        'messages',
        'message_echoes',
        'message_reactions',
        'messaging_postbacks',
    ],

    /*
    |--------------------------------------------------------------------------
    | Participant profile cache
    |--------------------------------------------------------------------------
    |
    | How long (in seconds) a participant's resolved display name is cached
    | before we ask the Graph API for it again.
    |
    */

    'profile_cache_ttl' => env('META_PROFILE_CACHE_TTL', 86400),

    /*
    |--------------------------------------------------------------------------
    | Attachment storage
    |--------------------------------------------------------------------------
    */
    'attachments_disk' => env('META_ATTACHMENTS_DISK') ?: 'public',
    'attachments_path' => 'meta-messages',
];
