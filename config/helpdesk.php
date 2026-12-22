<?php

return [
    'api_rate_limit'    => (int) env('API_RATE_LIMIT', 60),
    'intake_rate_limit' => (int) env('INTAKE_RATE_LIMIT', 10),
    'token_ttl_days'    => (int) env('TOKEN_TTL_DAYS', 30),
];
