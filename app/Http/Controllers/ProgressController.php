<?php

namespace App\Http\Controllers;

use App\Models\StressTest;

class ProgressController extends Controller
{
    public function show(StressTest $stressTest)
    {
        abort_unless($stressTest->user_id === auth()->id(), 404);

        $out = ['status' => $stressTest->status, 'progress' => null];

        if ($stressTest->status === 'running') {
            $file = storage_path('app/jmeter/test-' . (int) $stressTest->id . '/progress.json');

            // Abaikan file sisa dari run sebelumnya
            if (is_file($file) && $stressTest->started_at && filemtime($file) >= $stressTest->started_at->timestamp - 2) {
                $p = json_decode((string) @file_get_contents($file), true);

                if (is_array($p) && ($p['duration'] ?? 0) > 0) {
                    $p['percent'] = min(100, (int) round($p['elapsed'] / $p['duration'] * 100));
                    $p['remaining'] = max(0, $p['duration'] - $p['elapsed']);
                    $p['error_rate'] = $p['total'] > 0 ? round($p['failed'] / $p['total'] * 100, 1) : 0;
                    $out['progress'] = $p;
                }
            }
        }

        return response()->json($out);
    }
}
