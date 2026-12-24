<?php

namespace App\Services;

use App\Models\StressTest;
use Illuminate\Support\Facades\Cache;

class JtlStats
{
    public static function forTest(StressTest $test): ?array
    {
        $path = storage_path('app/jmeter/test-' . (int) $test->id . '/result.jtl');

        return self::forPath($path, (int) $test->id);
    }

    public static function forPath(string $path, ?int $testId = null): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        try {
            $key = 'jtl-stats-' . ($testId ?? 'custom') . '-' . md5($path) . '-' . filemtime($path) . '-' . filesize($path);

            return Cache::remember($key, 3600, fn () => self::compute($path));
        } catch (\Throwable $e) {
            return self::compute($path);
        }
    }

    public static function compute(string $path): ?array
    {
        $fh = fopen($path, 'r');

        if (! $fh) {
            return null;
        }

        $header = fgetcsv($fh, 0, ',', '"', '\\');

        if (! $header) {
            fclose($fh);
            return null;
        }

        $col = array_flip($header);

        if (! isset($col['elapsed'], $col['responseCode'])) {
            fclose($fh);
            return null;
        }

        $hist = [];
        $codes = [];
        $total = 0;

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $e = min(max(0, (int) $row[$col['elapsed']]), 60000);
            $hist[$e] = ($hist[$e] ?? 0) + 1;

            $code = (string) $row[$col['responseCode']];

            if (! isset($codes[$code]) && count($codes) >= 30) {
                $code = 'other';
            }

            $codes[$code] = ($codes[$code] ?? 0) + 1;
            $total++;
        }

        fclose($fh);

        if ($total === 0) {
            return null;
        }

        ksort($hist);
        arsort($codes);

        $p = [];

        foreach ([50, 90, 95, 99] as $pct) {
            $rank = (int) ceil($pct / 100 * $total);
            $cum = 0;

            foreach ($hist as $ms => $n) {
                $cum += $n;

                if ($cum >= $rank) {
                    $p[$pct] = $ms;
                    break;
                }
            }
        }

        return [
            'total' => $total,
            'min' => (int) array_key_first($hist),
            'p' => $p,
            'codes' => $codes,
        ];
    }
}
