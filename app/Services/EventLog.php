<?php

namespace App\Services;

use App\Models\StressTest;

class EventLog
{
    public static function read(StressTest $t, int $limit = 60): array
    {
        $file = storage_path('app/jmeter/test-' . (int) $t->id . '/events.txt');

        if (! is_file($file)) {
            return [];
        }
        if ($t->started_at && filemtime($file) < $t->started_at->timestamp - 2) {
            return [];
        }

        $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $out = [];

        foreach (array_slice($lines, -$limit) as $l) {
            [$s, $m] = array_pad(explode("\t", $l, 2), 2, '');
            $out[] = ['t' => (int) $s, 'm' => $m];
        }

        return $out;
    }
}
