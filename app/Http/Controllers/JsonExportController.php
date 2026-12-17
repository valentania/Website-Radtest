<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use App\Services\JtlStats;
use App\Services\JtlTimeSeries;
use App\Services\Thresholds;
use Illuminate\Support\Facades\Gate;

class JsonExportController extends Controller
{
    public function json(StressTest $stressTest)
    {
        Gate::authorize('export', $stressTest);
        abort_unless($stressTest->total_requests !== null, 404);

        $t = $stressTest;
        $st = JtlStats::forTest($t);
        $series = null;

        try {
            $series = JtlTimeSeries::fromFile(storage_path('app/jmeter/test-' . (int) $t->id . '/result.jtl'));
        } catch (\Throwable $e) {
            $series = null;
        }

        $iso = fn ($d) => $d ? $d->toIso8601String() : null;

        $data = [
            'test' => [
                'id' => $t->id,
                'name' => $t->name,
                'status' => $t->status,
                'started_at' => $iso($t->started_at),
                'completed_at' => $iso($t->completed_at),
            ],
            'config_snapshot' => $t->config_snapshot ? json_decode($t->config_snapshot, true) : null,
            'result' => [
                'total_requests' => $t->total_requests,
                'successful_requests' => $t->successful_requests,
                'failed_requests' => $t->failed_requests,
                'avg_response_time_ms' => $t->avg_response_time_ms,
                'max_response_time_ms' => $t->max_response_time_ms,
                'throughput_rps' => $t->throughput,
                'error_rate_pct' => $t->error_rate,
            ],
            'percentiles_ms' => $st ? ['min' => $st['min'], 'p50' => $st['p'][50] ?? null, 'p90' => $st['p'][90] ?? null, 'p95' => $st['p'][95] ?? null, 'p99' => $st['p'][99] ?? null] : null,
            'status_codes' => $st['codes'] ?? null,
            'thresholds' => Thresholds::evaluate($t, $st),
            'per_interval' => $series,
        ];

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, 'radtest-test-' . (int) $t->id . '.json', ['Content-Type' => 'application/json']);
    }
}
