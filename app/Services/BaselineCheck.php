<?php

namespace App\Services;

use App\Models\StressTest;

class BaselineCheck
{
    public const SLOWER_PCT = 10;
    public const THROUGHPUT_DROP_PCT = 10;
    public const ERROR_POINTS = 1.0;

    public static function sameConfig(StressTest $a, StressTest $b): bool
    {
        foreach (['virtual_users', 'duration_seconds', 'ramp_up_seconds', 'warmup_seconds', 'mode', 'request_rate', 'think_min_ms', 'think_max_ms'] as $k) {
            if ((string) $a->$k !== (string) $b->$k) {
                return false;
            }
        }

        return json_encode($a->stages) === json_encode($b->stages);
    }

    public static function metrics(StressTest $t, ?array $st): array
    {
        return [
            'avg' => $t->avg_response_time_ms === null ? null : (float) $t->avg_response_time_ms,
            'p95' => isset($st['p'][95]) ? (float) $st['p'][95] : null,
            'tp' => $t->throughput === null ? null : (float) $t->throughput,
            'err' => $t->error_rate === null ? null : (float) $t->error_rate,
        ];
    }

    public static function judge(array $b, array $c, bool $same): array
    {
        $defs = [
            ['avg', 'Average response', 'ms', 'low'],
            ['p95', 'p95 response', 'ms', 'low'],
            ['tp', 'Throughput', 'req/s', 'high'],
            ['err', 'Error rate', '%', 'err'],
        ];
        $rows = [];
        $reasons = [];

        foreach ($defs as [$k, $label, $unit, $kind]) {
            $bv = $b[$k] ?? null;
            $cv = $c[$k] ?? null;
            $row = ['label' => $label, 'unit' => $unit, 'base' => $bv, 'now' => $cv, 'delta' => null, 'bad' => false];

            if ($bv !== null && $cv !== null) {
                $row['delta'] = $bv == 0.0 ? null : round(($cv - $bv) / $bv * 100, 1);

                if ($kind === 'low' && $row['delta'] !== null && $row['delta'] > self::SLOWER_PCT) {
                    $row['bad'] = true;
                    $reasons[] = $label . ' is ' . $row['delta'] . '% slower';
                } elseif ($kind === 'high' && $row['delta'] !== null && $row['delta'] < -self::THROUGHPUT_DROP_PCT) {
                    $row['bad'] = true;
                    $reasons[] = $label . ' dropped ' . abs($row['delta']) . '%';
                } elseif ($kind === 'err' && ($cv - $bv) > self::ERROR_POINTS) {
                    $row['bad'] = true;
                    $reasons[] = $label . ' rose by ' . round($cv - $bv, 2) . ' points';
                }
            }

            $rows[] = $row;
        }

        return ['rows' => $rows, 'verdict' => ! $same ? 'unknown' : ($reasons ? 'regression' : 'ok'), 'reasons' => $reasons];
    }
}
