<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BaselineController extends Controller
{
    public function set(StressTest $stressTest)
    {
        Gate::authorize('baseline', $stressTest);

        if ($stressTest->status !== 'completed' || $stressTest->total_requests === null) {
            return back()->with('error', 'Only a completed test can be a baseline.');
        }

        DB::transaction(function () use ($stressTest) {
            StressTest::where('user_id', $stressTest->user_id)
                ->where('target_url', $stressTest->target_url)
                ->where('method', $stressTest->method)
                ->where('is_baseline', true)
                ->update(['is_baseline' => false]);

            StressTest::whereKey($stressTest->id)->update(['is_baseline' => true]);
        });

        return back()->with('success', 'Marked as the baseline for this target.');
    }

    public function clear(StressTest $stressTest)
    {
        Gate::authorize('baseline', $stressTest);

        StressTest::whereKey($stressTest->id)->update(['is_baseline' => false]);

        return back()->with('success', 'Baseline removed.');
    }
}
