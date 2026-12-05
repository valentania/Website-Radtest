<?php

namespace App\Services;

use App\Models\StressTest;

class Snapshot
{
    public static function of(StressTest $t): string
    {
        return json_encode([
            'captured_at' => now()->toIso8601String(),
            'engine' => 'radload',
            'config' => [
                'target_url' => $t->target_url,
                'method' => $t->method,
                'mode' => $t->mode,
                'test_type' => $t->test_type,
                'virtual_users' => $t->virtual_users,
                'ramp_up_seconds' => $t->ramp_up_seconds,
                'duration_seconds' => $t->duration_seconds,
                'warmup_seconds' => $t->warmup_seconds,
                'request_rate' => $t->request_rate,
                'think_min_ms' => $t->think_min_ms,
                'think_max_ms' => $t->think_max_ms,
                'stages' => $t->stages,
                'request_params' => $t->request_params,
                'body_type' => $t->body_type,
                'request_body' => $t->request_body,
                'thresholds' => ['p95_ms' => $t->threshold_p95_ms, 'error_pct' => $t->threshold_error_pct],
                'header_names' => array_column((array) $t->headers, 'name'),
                'auth' => ['type' => $t->auth_type, 'token_set' => (bool) $t->auth_type_token],
                'cookie_set' => (bool) $t->cookie_value,
            ],
        ], JSON_UNESCAPED_SLASHES);
    }
}
