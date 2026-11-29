<?php

namespace App\Services;

use App\Models\StressTest;

class Thresholds
{
    public static function evaluate(StressTest $t, ?array $st): ?array
    {
        if ($t->status !== 'completed') {
            return null;
        }

        $checks = [];

        if ($t->threshold_p95_ms !== null && $st && isset($st['p'][95])) {
            $v = (int) $st['p'][95];
            $checks[] = [
                'label' => 'p95 response time',
                'rule' => '<= ' . (int) $t->threshold_p95_ms . ' ms',
                'actual' => $v . ' ms',
                'ok' => $v <= (int) $t->threshold_p95_ms,
            ];
        }

        if ($t->threshold_error_pct !== null && $t->error_rate !== null) {
            $v = (float) $t->error_rate;
            $checks[] = [
                'label' => 'Error rate',
                'rule' => '<= ' . (float) $t->threshold_error_pct . ' %',
                'actual' => $v . ' %',
                'ok' => $v <= (float) $t->threshold_error_pct,
            ];
        }

        if (! $checks) {
            return null;
        }

        return ['passed' => ! in_array(false, array_column($checks, 'ok'), true), 'checks' => $checks];
    }
}
