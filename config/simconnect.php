<?php

/*
|--------------------------------------------------------------------------
| AirSpain ACARS
|--------------------------------------------------------------------------
|
| Settings for the simulator listener API (routes/api.php) and the "Start
| flight" button. The contract is docs/api.md in the AirSpain ACARS repo.
|
*/

return [
    /*
    | While a flight is open, the flight, its events, samples and reports live only in Redis; when it
    | ends (report accepted, cancelled, failed or abandoned) they move to the MySQL tables.
    | live_store: "redis" (production) or "array" (tests only: lost at the end of each request).
    | redis_connection: a connection of config/database.php; "simconnect" uses database 2, apart from
    | the permissions cache (database 0, connection "default") and the cache (database 1).
    */
    'live_store' => env('SIMCONNECT_LIVE_STORE', 'redis'),
    'redis_connection' => env('SIMCONNECT_REDIS_CONNECTION', 'simconnect'),

    // A listener older than this gets 426 and keeps its data until it is updated. Null: no minimum.
    'min_client_version' => env('SIMCONNECT_MIN_CLIENT_VERSION'),

    // Seconds between syncs without WebSocket, and with it.
    'poll_interval_s' => (int) env('SIMCONNECT_POLL_INTERVAL', 5),
    'heartbeat_interval_s' => (int) env('SIMCONNECT_HEARTBEAT_INTERVAL', 60),

    // Seconds between position samples during a flight.
    'sample_interval_s' => (int) env('SIMCONNECT_SAMPLE_INTERVAL', 5),

    // Pairing codes: lifetime in minutes.
    'code_ttl_minutes' => 5,

    // A PC that synced within this many seconds is online.
    'online_window_s' => 150,

    // "Take flight" not accepted within this many seconds: failed (listener offline).
    'request_timeout_s' => 20,

    // An active flight without data for this many minutes is abandoned (late data is still accepted).
    'abandon_after_minutes' => (int) env('SIMCONNECT_ABANDON_AFTER_MINUTES', 360),

    // How many times a report is answered 409 missing_events before it is accepted and marked for review.
    'report_missing_rounds' => 1,

    // If set: an arrival farther than this (NM) from the booked arrival airport answers keep_tracking
    // (fuel stop or diversion: the listener carries on). Null: never.
    'keep_tracking_if_away_nm' => env('SIMCONNECT_KEEP_TRACKING_IF_AWAY_NM'),

    // Optional WebSocket (Laravel Reverb or Pusher). Without it the listener polls.
    'websocket' => [
        'enabled' => (bool) env('SIMCONNECT_WEBSOCKET', false),
        'host' => env('SIMCONNECT_WS_HOST', env('REVERB_HOST')),
        'port' => (int) env('SIMCONNECT_WS_PORT', env('REVERB_PORT', 443)),
        'app_key' => env('SIMCONNECT_WS_KEY', env('REVERB_APP_KEY')),
        'app_secret' => env('SIMCONNECT_WS_SECRET', env('REVERB_APP_SECRET')),
    ],
];
