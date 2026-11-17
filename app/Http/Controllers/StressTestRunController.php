<?php

namespace App\Http\Controllers;

use App\Jobs\RunStressTestJob;
use App\Models\StressTest;
use App\Services\JmeterService;
use InvalidArgumentException;
use RuntimeException;

class StressTestRunController extends Controller
{
    public function run(StressTest $stressTest, JmeterService $svc)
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
                'updated_at' => now(),
            ]);

        if (! $claimed) {
            return back()->with('error', 'Test ini tidak bisa dijalankan dari status saat ini.');
        }

        RunStressTestJob::dispatch($stressTest->id);
        \App\Services\AppNotifier::push($stressTest, 'started');

        return redirect()
            ->route('stress-tests.show', $stressTest)
            ->with('success', 'Test dimulai. Pastikan queue worker sedang berjalan.');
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
                $stopped ? 'Test dihentikan.' : 'Test ini tidak sedang berjalan.'
            );
    }
}
