<?php

namespace App\Http\Controllers;

use App\Jobs\RunStressTestJob;
use App\Models\StressTest;
use App\Services\LoadEngineService;
use InvalidArgumentException;
use RuntimeException;

class StressTestRunController extends Controller
{
    public function run(StressTest $stressTest, LoadEngineService $svc)
    {
        abort_unless($stressTest->user_id === auth()->id(), 404);

        // Periksa dulu supaya pesan penolakan langsung tampil
        try {
            $svc->validate($stressTest);
        } catch (InvalidArgumentException | RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (StressTest::where('status', 'running')->exists()) {
            return back()->with('error', 'Masih ada test yang sedang berjalan. Tunggu selesai atau hentikan dulu.');
        }

        // Klaim atomik: hanya satu request yang bisa mengubah status jadi running
        $claimed = StressTest::whereKey($stressTest->id)
            ->whereIn('status', ['pending', 'completed', 'failed', 'stopped'])
            ->update([
                'status' => 'running',
                'started_at' => now(),
                'completed_at' => null,
                'process_id' => null,
                'error_message' => null,
                'total_requests' => null,
                'successful_requests' => null,
                'failed_requests' => null,
                'avg_response_time_ms' => null,
                'max_response_time_ms' => null,
                'throughput' => null,
                'error_rate' => null,
                'is_baseline' => false,
                'config_snapshot' => \App\Services\Snapshot::of($stressTest),
                'updated_at' => now(),
            ]);

        if (! $claimed) {
            return back()->with('error', 'This test cannot be run from its current status.');
        }

        RunStressTestJob::dispatch($stressTest->id);
        \App\Services\AppNotifier::push($stressTest, 'started');

        return redirect()
            ->route('stress-tests.show', $stressTest)
            ->with('success', 'Test started. Make sure the queue worker is running.');
    }

    public function stop(StressTest $stressTest)
    {
        abort_unless($stressTest->user_id === auth()->id(), 404);

        $stopped = StressTest::whereKey($stressTest->id)
            ->where('status', 'running')
            ->update([
                'status' => 'stopped',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        if ($stopped) {
            \App\Services\AppNotifier::push($stressTest, 'stopped');
        }

        return redirect()
            ->route('stress-tests.show', $stressTest)
            ->with(
                $stopped ? 'success' : 'error',
                $stopped ? 'Test stopped.' : 'This test is not running.'
            );
    }
}
