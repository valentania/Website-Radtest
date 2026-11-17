<?php

namespace App\Jobs;

use App\Models\StressTest;
use App\Services\JmeterService;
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

    public function handle(JmeterService $svc): void
    {
        $test = StressTest::find($this->testId);

        // Kalau sudah di-stop sebelum job mulai, jangan dijalankan
        if (! $test || $test->status !== 'running') {
            return;
        }

        try {
            $jmx = $svc->buildJmx($test);
            $dir = $svc->workDir($test);
            $jtl = $dir . '/result.jtl';
            $log = $dir . '/jmeter.log';
            @unlink($jtl);

            $test->update([
                'started_at' => now(),
                'jmx_path' => $jmx,
                'jtl_path' => $jtl,
            ]);

            $limit = $test->duration_seconds + $test->ramp_up_seconds + config('jmeter.timeout_grace_seconds');
            $deadline = time() + $limit;

            // Array argumen: tanpa shell, aman dari command injection
            $proc = Process::timeout($limit + 30)->start([
                config('jmeter.path'), '-n', '-f',
                '-t', $jmx,
                '-l', $jtl,
                '-j', $log,
            ]);

            $test->update(['process_id' => $proc->id()]);

            while ($proc->running()) {
                if ($this->isStopped()) {
                    $this->kill($proc, $jmx);
                    $this->saveStopped($svc, $jtl);
                    return;
                }

                if (time() > $deadline) {
                    $this->kill($proc, $jmx);
                    throw new RuntimeException('JMeter melewati batas waktu dan dihentikan.');
                }

                sleep(1);
            }

            $result = $proc->wait();

            if ($this->isStopped()) {
                $this->saveStopped($svc, $jtl);
                return;
            }

            if (! $result->successful() || ! is_file($jtl)) {
                throw new RuntimeException('JMeter gagal dijalankan (kode ' . $result->exitCode() . '). Lihat ' . $log);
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

    private function saveStopped(JmeterService $svc, string $jtl): void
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
     * Skrip jmeter menjalankan java sebagai proses lain, jadi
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
