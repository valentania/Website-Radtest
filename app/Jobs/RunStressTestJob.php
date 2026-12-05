<?php

namespace App\Jobs;

use App\Models\StressTest;
use App\Services\LoadEngineService;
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

        // Kalau sudah di-stop sebelum job mulai, jangan dijalankan
        if (! $test || $test->status !== 'running') {
            return;
        }

                try {
            $engine = app(\App\Services\LoadEngineService::class);
            $engine->validate($test);

            $dir = $engine->workDir($test);
            $jtl = $dir . '/result.jtl';
            $jmx = $jtl;
            $log = $dir . '/engine.log';
            @unlink($jtl);

            $test->update([
                'started_at' => now(),
                'jmx_path' => null,
                'jtl_path' => $jtl,
            ]);

            $limit = $test->duration_seconds + $test->ramp_up_seconds + (int) $test->warmup_seconds + config('engine.timeout_grace_seconds');
            $deadline = time() + $limit;

            $proc = Process::timeout($limit + 30)->start($engine->command($test, $jtl));
            

            $test->update(['process_id' => $proc->id()]);

            while ($proc->running()) {
                if ($this->isStopped()) {
                    $this->kill($proc, $jmx);
                    $this->saveStopped($svc, $jtl);
                    return;
                }

                if (time() > $deadline) {
                    $this->kill($proc, $jmx);
                    throw new RuntimeException('The load engine exceeded its time limit and was stopped.');
                }

                sleep(1);
            }

            $result = $proc->wait();

            if ($this->isStopped()) {
                $this->saveStopped($svc, $jtl);
                return;
            }

            if (! $result->successful() || ! is_file($jtl)) {
                throw new RuntimeException('Load engine failed to run (code ' . $result->exitCode() . ' See ' . $log);
            }

            $stats = $svc->parseJtl($jtl);

            // Hanya ditulis kalau status masih running (tidak menimpa "stopped")
            StressTest::whereKey($this->testId)->where('status', 'running')->update($stats + [
                'status' => 'completed',
                'completed_at' => now(),
                'process_id' => null,
                'updated_at' => now(),
            ]);

            \App\Services\AppNotifier::push(StressTest::find($this->testId), 'completed', number_format($stats['total_requests']) . ' request');
        } catch (Throwable $e) {
            $this->markFailed($e);
        }
    }

    public function failed(Throwable $e): void
    {
        $this->markFailed($e);
    }

    private function isStopped(): bool
    {
        return StressTest::whereKey($this->testId)->value('status') === 'stopped';
    }

    private function markFailed(Throwable $e): void
    {
        $changed = StressTest::whereKey($this->testId)->where('status', 'running')->update([
            'status' => 'failed',
            'error_message' => Str::limit($e->getMessage(), 1000),
            'completed_at' => now(),
            'process_id' => null,
            'updated_at' => now(),
        ]);

        if ($changed) {
            \App\Services\AppNotifier::push(StressTest::find($this->testId), 'failed', Str::limit($e->getMessage(), 120));
        }
    }

    private function saveStopped(LoadEngineService $svc, string $jtl): void
    {
        $data = ['process_id' => null, 'updated_at' => now()];

        try {
            $data += $svc->parseJtl($jtl);
        } catch (Throwable $e) {
            // Belum ada hasil yang bisa dibaca, tidak apa-apa
        }

        StressTest::whereKey($this->testId)->update($data);
    }

    /**
     * Process lookup by output file path,
     * selain signal ke proses utama, java dicari lewat path .jmx unik.
     */
    private function kill(InvokedProcess $proc, string $jmx): void
    {
        try {
            $proc->signal(15);
        } catch (Throwable $e) {
            // proses mungkin sudah selesai
        }

        Process::run(['pkill', '-TERM', '-f', $jmx]);
        sleep(2);

        if ($proc->running()) {
            Process::run(['pkill', '-KILL', '-f', $jmx]);
        }
    }
}
