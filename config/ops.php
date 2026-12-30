<?php

return [
    'alert_email' => env('OPS_ALERT_EMAIL'),

    'heartbeat_max_age' => (int) env('OPS_HEARTBEAT_MAX_AGE', 180),
];
