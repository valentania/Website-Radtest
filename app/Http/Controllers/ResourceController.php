<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;

class ResourceController extends Controller
{
    public function show()
    {
        $stat = @file('/proc/stat');
        $mem = @file('/proc/meminfo');
        $net = @file('/proc/net/dev') ?: [];

        if (! $stat || ! $mem) {
            return response()->json(['available' => false]);
        }

        $cpu = preg_split('/\s+/', trim($stat[0]));
        $vals = array_map('intval', array_slice($cpu, 1, 8));
        $total = array_sum($vals);
        $idle = ($vals[3] ?? 0) + ($vals[4] ?? 0);

        $rx = 0;
        $tx = 0;
        foreach (array_slice($net, 2) as $line) {
            [$name, $rest] = array_pad(explode(':', $line, 2), 2, '');
            if (trim($name) === 'lo' || $rest === '') {
                continue;
            }
            $f = preg_split('/\s+/', trim($rest));
            $rx += (int) ($f[0] ?? 0);
            $tx += (int) ($f[8] ?? 0);
        }

        $m = [];
        foreach ($mem as $l) {
            if (preg_match('/^(MemTotal|MemAvailable):\s+(\d+)/', $l, $x)) {
                $m[$x[1]] = (int) $x[2];
            }
        }

        $out = ['available' => true, 'cpu' => null, 'rx' => null, 'tx' => null, 'warn' => false];

        if (! empty($m['MemTotal'])) {
            $out['ram_total_mb'] = (int) round($m['MemTotal'] / 1024);
            $out['ram_used_mb'] = (int) round(($m['MemTotal'] - ($m['MemAvailable'] ?? 0)) / 1024);
        }

        $now = microtime(true);
        $prev = Cache::get('resource-prev');

        if (! $prev || $now - $prev['now'] >= 1) {
            if ($prev) {
                $dt = $total - $prev['total'];
                $sec = $now - $prev['now'];
                if ($dt > 0) {
                    $out['cpu'] = round((1 - ($idle - $prev['idle']) / $dt) * 100, 1);
                    $out['warn'] = $out['cpu'] >= 80;
                }
                $out['rx'] = max(0, (int) round(($rx - $prev['rx']) / $sec));
                $out['tx'] = max(0, (int) round(($tx - $prev['tx']) / $sec));
            }
            Cache::put('resource-prev', compact('total', 'idle', 'rx', 'tx', 'now'), 120);
        }

        return response()->json($out);
    }
}
