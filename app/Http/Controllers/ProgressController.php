<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\Gate;

class ProgressController extends Controller
{
    public function show(StressTest $stressTest)
    {
        Gate::authorize('view', $stressTest);

        $out = ['status' => $stressTest->status, 'progress' => null];

        if ($stressTest->status === 'running') {
            $file = storage_path('app/jmeter/test-' . (int) $stressTest->id . '/progress.json');

            if (is_file($file) && $stressTest->started_at && filemtime($file) >= $stressTest->started_at->timestamp - 2) {
                $p = json_decode((string) @file_get_contents($file), true);

                if (is_array($p) && ($p['duration'] ?? 0) > 0) {
                    $p['percent'] = min(100, (int) round($p['elapsed'] / $p['duration'] * 100));
                    $p['remaining'] = max(0, $p['duration'] - $p['elapsed']);
                    $p['error_rate'] = $p['total'] > 0 ? round($p['failed'] / $p['total'] * 100, 1) : 0;
                    $p['stage'] = $this->stageAt($stressTest->stages, (int) $p['elapsed']);
                    $p['warmup'] = (int) $stressTest->warmup_seconds;
                    $p['in_warmup'] = $p['warmup'] > 0 && $p['elapsed'] < $p['warmup'];
                    $out['progress'] = $p;
                }
            }
        }

        if ($stressTest->status === 'running') {
            $out['events'] = \App\Services\EventLog::read($stressTest, 30);
        }

        return response()->json($out);
    }

    private function stageAt($stages, int $elapsed): ?array
    {
        if (! is_array($stages) || ! $stages) {
            return null;
        }

        $acc = 0;
        $prev = 0;
        $last = array_key_last($stages);

        foreach ($stages as $i => $s) {
            $end = $acc + (int) $s['duration'];

            if ($elapsed < $end || $i === $last) {
                return [
                    'index' => $i + 1,
                    'total' => count($stages),
                    'from' => $prev,
                    'target' => (int) $s['target'],
                    'left' => max(0, $end - $elapsed),
                ];
            }

            $acc = $end;
            $prev = (int) $s['target'];
        }

        return null;
    }
}
