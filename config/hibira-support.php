<?php

return [

    /*
    | A Live Chat API key with write access (lck_…), from Settings ›
    | Developers in Hibira Live Chat
    | (https://hibira.io/portal/live-chat/developers). Keep it server side.
    */
    'key' => env('HIBIRA_LIVECHAT_KEY'),

    /*
    | The signing secret (lcwh_…) of the webhook endpoint that points at
    | this app, so new messages show up in the inbox the moment they arrive.
    | `php artisan hibira-support:webhook` creates the endpoint and prints
    | it. Without it the inbox checks for new messages every few seconds.
    */
    'webhook_secret' => env('HIBIRA_LIVECHAT_WEBHOOK_SECRET'),

    /*
    | Where Hibira sends the webhooks: https://your-app.example/{path}.
    */
    'webhook_path' => env('HIBIRA_SUPPORT_WEBHOOK_PATH', 'hibira-support/webhook'),

    /*
    | Seconds between checks for new messages when no webhook is set up, or
    | while the live connection is down.
    */
    'poll_seconds' => 10,

    /*
    | Where the Live Chat API runs.
    */
    'api' => env('HIBIRA_LIVECHAT_API', 'https://api.hibira.io/live-chat/v1'),

    /*
    | Where Live Chat's own settings live, linked from the inbox.
    */
    'portal' => env('HIBIRA_LIVECHAT_PORTAL', 'https://hibira.io/portal/live-chat'),

];
