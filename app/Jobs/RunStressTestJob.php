<?php

namespace App\Jobs;

use App\Models\StressTest;
use App\Services\LoadEngineService;
use App\Services\AppNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RunStressTestJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 4000;

    public function __construct(public int $testId)
    {
    }

    public function handle(LoadEngineService $svc): void
    {
        $test = StressTest::find($this->testId);

        if (! $test || $test->status !== 'running') {
            return;
        }

        $processes = [];
        $pidFile = null;

        try {
            $svc->validate($test);

            $targets = $test->targets;
            $isMulti = is_array($targets) && count($targets) > 0;

            if ($isMulti && count($targets) > 5) {
                throw new RuntimeException('Maximum 5 URLs are allowed.');
            }

            $dir = $svc->workDir($test);

            $limit = (int) $test->duration_seconds
                + (int) $test->ramp_up_seconds
                + (int) $test->warmup_seconds
                + (int) config('engine.timeout_grace_seconds', 30);

            $deadline = time() + $limit;
            $pidFile = $dir . '/process-pids.json';

            @unlink($pidFile);

            $test->update([
                'started_at' => now(),
                'jmx_path' => null,
                'jtl_path' => $isMulti
                    ? $dir . '/target-1/result.jtl'
                    : $dir . '/result.jtl',
            ]);

            /*
             * Single URL
             */
            if (! $isMulti) {
                $jtl = $dir . '/result.jtl';

                @unlink($jtl);

                $proc = Process::timeout($limit + 30)
                    ->start($svc->command($test, $jtl));

                $processes[] = [
                    'process' => $proc,
                    'jtl' => $jtl,
                    'url' => $test->target_url,
                    'method' => $test->method,
                ];

                $this->savePids($processes, $pidFile);

                $test->update([
                    'process_id' => $proc->id(),
                ]);
            }

            /*
             * Multi URL: setiap target memiliki proses sendiri.
             * Semua proses dimulai sebelum menunggu hasil.
             */
            else {
                foreach (array_values($targets) as $index => $target) {
                    $number = $index + 1;
                    $targetDir = $dir . '/target-' . $number;

                    if (! is_dir($targetDir)
                        && ! mkdir($targetDir, 0755, true)
                        && ! is_dir($targetDir)) {
                        throw new RuntimeException(
                            'Cannot create directory for target ' . $number
                        );
                    }

                    $jtl = $targetDir . '/result.jtl';

                    @unlink($jtl);

                    $proc = Process::timeout($limit + 30)
                        ->start(
                            $svc->commandForTarget($test, $target, $jtl)
                        );

                    $processes[] = [
                        'process' => $proc,
                        'jtl' => $jtl,
                        'url' => $target['url'],
                        'method' => $target['method'] ?? 'GET',
                    ];

                    $this->savePids($processes, $pidFile);
                }

                $test->update([
                    'process_id' => $processes[0]['process']->id(),
                ]);
            }

            /*
             * Monitor semua proses.
             */
            while ($this->hasRunningProcess($processes)) {
                if ($this->isStopped()) {
                    $this->killAll($processes);
                    $this->saveStopped($svc, $processes, $isMulti);
                    return;
                }

                if (time() > $deadline) {
                    $this->killAll($processes);

                    throw new RuntimeException(
                        'The load engine exceeded its time limit.'
                    );
                }

                sleep(1);
            }

            if ($this->isStopped()) {
                $this->saveStopped($svc, $processes, $isMulti);
                return;
            }

            /*
             * Ambil hasil setiap proses.
             */
            $targetResults = [];

            foreach ($processes as $item) {
                $result = $item['process']->wait();

                if (! $result->successful() || ! is_file($item['jtl'])) {
                    throw new RuntimeException(
                        'Load engine failed for URL: ' . $item['url']
                        . '. Exit code: ' . $result->exitCode()
                    );
                }

                $stats = $svc->parseJtl($item['jtl']);

                $targetResults[] = [
                    'url' => $item['url'],
                    'method' => $item['method'],
                    'stats' => $stats,
                ];
            }

            /*
             * Simpan hasil agregat.
             */
            $stats = $isMulti
                ? $this->aggregateStats($targetResults)
                : $targetResults[0]['stats'];

            $update = $stats + [
                'status' => 'completed',
                'completed_at' => now(),
                'process_id' => null,
                'updated_at' => now(),
            ];

            if ($isMulti) {
                $update['target_results'] = $targetResults;
            }

            StressTest::whereKey($this->testId)
                ->where('status', 'running')
                ->update($update);

            $finished = StressTest::find($this->testId);

            if ($finished && $finished->status === 'completed') {
                AppNotifier::push(
                    $finished,
                    'completed',
                    number_format($stats['total_requests'] ?? 0) . ' request'
                );
            }
        } catch (Throwable $e) {
            $this->killAll($processes);
            $this->markFailed($e);
        } finally {
            if ($pidFile && is_file($pidFile)) {
                @unlink($pidFile);
            }
        }
    }

    public function failed(Throwable $e): void
    {
        $this->markFailed($e);
    }

    private function isStopped(): bool
    {
        return StressTest::whereKey($this->testId)
            ->value('status') === 'stopped';
    }

    private function hasRunningProcess(array $processes): bool
    {
        foreach ($processes as $item) {
            if ($item['process']->running()) {
                return true;
            }
        }

        return false;
    }

    private function savePids(array $processes, string $pidFile): void
    {
        $pids = [];

        foreach ($processes as $item) {
            $pids[] = (int) $item['process']->id();
        }

        file_put_contents(
            $pidFile,
            json_encode($pids),
            LOCK_EX
        );

        @chmod($pidFile, 0600);
    }


private function killAll(array $processes): void
{
    // Tahap 1: Minta semua proses berhenti secara normal.
    foreach ($processes as $item) {
        $proc = $item['process'];

        try {
            if ($proc->running()) {
                $proc->signal(15); // SIGTERM
            }
        } catch (Throwable $e) {
            // Proses mungkin sudah selesai.
        }
    }

    // Tahap 2: Beri waktu maksimal 5 detik untuk berhenti.
    $deadline = microtime(true) + 5;

    do {
        $stillRunning = false;

        foreach ($processes as $item) {
            try {
                if ($item['process']->running()) {
                    $stillRunning = true;
                    break;
                }
            } catch (Throwable $e) {
                // Abaikan proses yang sudah tidak tersedia.
            }
        }

        if (! $stillRunning) {
            break;
        }

        usleep(250000);
    } while (microtime(true) < $deadline);

    // Tahap 3: Paksa berhenti hanya untuk proses yang masih berjalan.
    foreach ($processes as $item) {
        $proc = $item['process'];

        try {
            if ($proc->running()) {
                $proc->signal(9); // SIGKILL
            }
        } catch (Throwable $e) {
            // Proses mungkin sudah selesai.
        }
    }
}

    private function saveStopped(
        LoadEngineService $svc,
        array $processes,
        bool $isMulti
    ): void {
        $results = [];

        foreach ($processes as $item) {
            try {
                $stats = $svc->parseJtl($item['jtl']);

                $results[] = [
                    'url' => $item['url'],
                    'method' => $item['method'],
                    'stats' => $stats,
                ];
            } catch (Throwable $e) {
                // Hasil parsial mungkin belum tersedia.
            }
        }

        $data = [
            'process_id' => null,
            'updated_at' => now(),
        ];

        if (count($results) > 0) {
            $data += $this->aggregateStats($results);
        }

        if ($isMulti) {
            $data['target_results'] = $results;
        }

        StressTest::whereKey($this->testId)
            ->where('status', 'stopped')
            ->update($data);
    }

private function aggregateStats(array $results): array
{
    $allStats = array_column($results, 'stats');

    if (count($allStats) === 0) {
        return [];
    }

    $total = 0;
    $success = 0;
    $failed = 0;
    $weightedResponse = 0.0;
    $maxResponse = 0;
    $throughput = 0.0;

    foreach ($allStats as $stats) {
        $requests = (int) ($stats['total_requests'] ?? 0);

        $total += $requests;
        $success += (int) ($stats['successful_requests'] ?? 0);
        $failed += (int) ($stats['failed_requests'] ?? 0);

        $weightedResponse +=
            (float) ($stats['avg_response_time_ms'] ?? 0) * $requests;

        $maxResponse = max(
            $maxResponse,
            (int) ($stats['max_response_time_ms'] ?? 0)
        );

        $throughput += (float) ($stats['throughput'] ?? 0);
    }

    return [
        'total_requests' => $total,
        'successful_requests' => $success,
        'failed_requests' => $failed,
        'avg_response_time_ms' => $total > 0
            ? round($weightedResponse / $total, 2)
            : 0,
        'max_response_time_ms' => $maxResponse,
        'throughput' => round($throughput, 2),
        'error_rate' => $total > 0
            ? round(($failed / $total) * 100, 2)
            : 0,
    ];
}

    private function markFailed(Throwable $e): void
    {
        $message = Str::limit($e->getMessage(), 1000);

        $changed = StressTest::whereKey($this->testId)
            ->where('status', 'running')
            ->update([
                'status' => 'failed',
                'error_message' => $message,
                'completed_at' => now(),
                'process_id' => null,
                'updated_at' => now(),
            ]);

        if ($changed) {
            AppNotifier::push(
                StressTest::find($this->testId),
                'failed',
                Str::limit($message, 120)
            );
        }
    }
}
