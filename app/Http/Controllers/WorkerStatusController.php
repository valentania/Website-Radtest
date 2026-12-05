<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\DB;

class WorkerStatusController extends Controller
{
    public function show()
    {
        try {
            $waiting = DB::table('jobs')->whereNull('reserved_at')->count();
            $stuck = DB::table('jobs')->whereNull('reserved_at')->where('created_at', '<', time() - 20)->count();
        } catch (\Throwable $e) {
            return response()->json(['state' => 'unknown', 'label' => 'Worker status unavailable']);
        }

        $running = StressTest::where('status', 'running')->exists();

        if ($stuck > 0) {
            return response()->json(['state' => 'offline', 'label' => 'Worker not responding']);
        }
        if ($running) {
            return response()->json(['state' => 'busy', 'label' => $waiting > 0 ? 'Worker busy, ' . $waiting . ' queued' : 'Worker busy']);
        }
        if ($waiting > 0) {
            return response()->json(['state' => 'queue', 'label' => 'Queue: ' . $waiting]);
        }

        return response()->json(['state' => 'idle', 'label' => 'Worker idle']);
    }
}
