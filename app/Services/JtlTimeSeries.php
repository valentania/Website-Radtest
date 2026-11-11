<?php

namespace App\Services;

class JtlTimeSeries
{
    /**
     * Membaca JTL dan mengelompokkan per detik (atau per beberapa detik
     * kalau test panjang). Mengembalikan null kalau datanya tidak ada.
     */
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

        // [jumlah request, total elapsed, jumlah gagal] per detik
        $secs = [];

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $s = intdiv((int) $row[$col['timeStamp']], 1000);
            $secs[$s] ??= [0, 0, 0];
            $secs[$s][0]++;
            $secs[$s][1] += (int) $row[$col['elapsed']];

            if (strtolower($row[$col['success']]) !== 'true') {
                $secs[$s][2]++;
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
        foreach ($secs as $s => [$n, $sum, $err]) {
            $i = intdiv($s - $first, $bucket);
            $grouped[$i] ??= [0, 0, 0];
            $grouped[$i][0] += $n;
            $grouped[$i][1] += $sum;
            $grouped[$i][2] += $err;
        }

        $maxIndex = max(array_keys($grouped));
        $labels = [];
        $avg = [];
        $throughput = [];
        $counts = [];

        for ($i = 0; $i <= $maxIndex; $i++) {
            [$n, $sum] = $grouped[$i] ?? [0, 0, 0];

            $labels[] = $i * $bucket;
            $counts[] = $n;
            $avg[] = $n > 0 ? round($sum / $n, 2) : null;
            $throughput[] = round($n / $bucket, 2);
        }

        return [
            'bucket' => $bucket,
            'labels' => $labels,
            'avg' => $avg,
            'throughput' => $throughput,
            'counts' => $counts,
        ];
    }
}
