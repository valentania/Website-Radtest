<?php

namespace App\Services;

class JtlTimeSeries
{
    public static function fromFile(string $path, int $maxPoints = 120): ?array
    {
        if (! is_file($path)) {
            return null;
        }

        $fh = fopen($path, 'r');
        $header = fgetcsv($fh, 0, ',', '"', '\\');

        if (! $header) {
            fclose($fh);
            return null;
        }

        $col = array_flip($header);
        foreach (['timeStamp', 'elapsed', 'success'] as $needed) {
            if (! isset($col[$needed])) {
                fclose($fh);
                return null;
            }
        }
        $hasUsers = isset($col['grpThreads']);

        // [jumlah request, total elapsed, jumlah gagal, user tertinggi] per detik
        $secs = [];

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $s = intdiv((int) $row[$col['timeStamp']], 1000);
            $secs[$s] ??= [0, 0, 0, 0];
            $secs[$s][0]++;
            $secs[$s][1] += (int) $row[$col['elapsed']];

            if (strtolower($row[$col['success']]) !== 'true') {
                $secs[$s][2]++;
            }
            if ($hasUsers) {
                $secs[$s][3] = max($secs[$s][3], (int) $row[$col['grpThreads']]);
            }
        }

        fclose($fh);

        if (! $secs) {
            return null;
        }

        $first = min(array_keys($secs));
        $last = max(array_keys($secs));
        $span = $last - $first + 1;
        $bucket = max(1, (int) ceil($span / $maxPoints));

        $grouped = [];
        foreach ($secs as $s => $v) {
            $i = intdiv($s - $first, $bucket);
            $grouped[$i] ??= [0, 0, 0, 0];
            $grouped[$i][0] += $v[0];
            $grouped[$i][1] += $v[1];
            $grouped[$i][2] += $v[2];
            $grouped[$i][3] = max($grouped[$i][3], $v[3]);
        }

        $maxIndex = max(array_keys($grouped));
        $labels = [];
        $avg = [];
        $throughput = [];
        $counts = [];
        $users = [];

        for ($i = 0; $i <= $maxIndex; $i++) {
            $g = $grouped[$i] ?? [0, 0, 0, 0];

            $labels[] = $i * $bucket;
            $counts[] = $g[0];
            $avg[] = $g[0] > 0 ? round($g[1] / $g[0], 2) : null;
            $throughput[] = round($g[0] / $bucket, 2);
            $users[] = $hasUsers ? $g[3] : null;
        }

        return [
            'bucket' => $bucket,
            'labels' => $labels,
            'avg' => $avg,
            'throughput' => $throughput,
            'counts' => $counts,
            'users' => $users,
        ];
    }
}