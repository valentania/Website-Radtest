<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use App\Services\JtlTimeSeries;
use App\Services\JtlStats;
use Illuminate\Support\Facades\Gate;

class ExportController extends Controller
{
    private function safe($v): string
    {
        $s = (string) $v;

        return $s !== '' && strpos("=+-@\t\r", $s[0]) !== false ? "'" . $s : $s;
    }

    public function csv(StressTest $stressTest)
    {
        Gate::authorize('export', $stressTest);
        abort_unless($stressTest->total_requests !== null, 404);

        $t = $stressTest;
        $series = null;
        $stats = JtlStats::forTest($t);

        try {
            $series = JtlTimeSeries::fromFile(storage_path('app/jmeter/test-' . (int) $t->id . '/result.jtl'));
        } catch (\Throwable $e) {
            $series = null;
        }

        $name = 'radtest-test-' . (int) $t->id . '.csv';

        return response()->streamDownload(function () use ($t, $series, $stats) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF");

            $put = fn (array $r) => fputcsv($o, array_map(fn ($v) => $this->safe($v), $r), ',', '"', '\\');

            $put(['RADTEST Report']);
            $put(['Test name', $t->name]);
            $put(['Status', $t->status]);
            $put(['Target', $t->method . ' ' . $t->target_url]);
            $put(['Virtual users', $t->virtual_users]);
            $put(['Ramp-up (s)', $t->ramp_up_seconds]);
            $put(['Duration (s)', $t->duration_seconds]);
            $put(['Request rate (req/s)', $t->request_rate ?: 'No limit']);
            $put(['Started at', $t->started_at ? $t->started_at->format('Y-m-d H:i:s') : '-']);
            $put(['Completed at', $t->completed_at ? $t->completed_at->format('Y-m-d H:i:s') : '-']);
            $put([]);
            $put(['Total requests', $t->total_requests]);
            $put(['Successful', $t->successful_requests]);
            $put(['Failed', $t->failed_requests]);
            $put(['Avg response (ms)', $t->avg_response_time_ms]);
            $put(['Max response (ms)', $t->max_response_time_ms]);
            $put(['Throughput (req/s)', $t->throughput]);
            $put(['Error rate (%)', $t->error_rate]);

            if ($stats && isset($stats['p'])) {
                $put(['Percentiles']);
                $put(['p50 response (ms)', $stats['p'][50] ?? '-']);
                $put(['p90 response (ms)', $stats['p'][90] ?? '-']);
                $put(['p95 response (ms)', $stats['p'][95] ?? '-']);
                $put(['p99 response (ms)', $stats['p'][99] ?? '-']);
            }


            if ($t->auth_type === 'bearer' || $t->cookie_value || ! empty($t->headers)) {
                $put([]);
                $put(['Authorization & Headers']);
                if ($t->auth_type === 'bearer') {
                    $put(['Authorization', 'Bearer ' . \App\Services\Mask::secret($t->auth_type_token)]);
                }
                if ($t->cookie_value) {
                    $put(['Cookie', \App\Services\Mask::secret($t->cookie_value)]);
                }
                foreach ((array) $t->headers as $h) {
                    $put([$h['name'], \App\Services\Mask::secret($h['value'])]);
                }
            }

            $th = \App\Services\Thresholds::evaluate($t, \App\Services\JtlStats::forTest($t));
            if ($th) {
                $put([]);
                $put(['Thresholds', $th['passed'] ? 'PASSED' : 'FAILED']);
                foreach ($th['checks'] as $c) {
                    $put([$c['label'], 'limit ' . $c['rule'], 'actual ' . $c['actual'], $c['ok'] ? 'Pass' : 'Fail']);
                }
            }

            if ($series) {
                $put([]);
                $put(['Second', 'Requests', 'Avg response (ms)', 'Throughput (req/s)']);
                foreach ($series['labels'] as $i => $label) {
                    $put([$label, $series['counts'][$i], $series['avg'][$i] ?? '', $series['throughput'][$i]]);
                }
            }

            fclose($o);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
