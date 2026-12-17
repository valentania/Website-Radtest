<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Support\Facades\Gate;

class CloneController extends Controller
{
    public function show(StressTest $stressTest)
    {
        Gate::authorize('clone', $stressTest);

        $t = $stressTest;
        $type = $t->test_type ?: (! empty($t->stages) ? 'custom' : null);

        $input = [
            'name' => mb_substr('Copy of ' . $t->name, 0, 255),
            'target_url' => $t->target_url,
            'method' => $t->method,
            'virtual_users' => $t->virtual_users,
            'ramp_up_seconds' => $t->ramp_up_seconds,
            'duration_seconds' => $t->duration_seconds,
            'params' => $t->request_params ?: [],
            'body_type' => $t->body_type,
            'request_body' => $t->request_body,
            'request_rate' => $t->request_rate,
            'mode' => $t->mode ?? 'vu',
            'warmup_seconds' => $t->warmup_seconds,
            'think_min_ms' => $t->think_min_ms,
            'think_max_ms' => $t->think_max_ms,
            'test_type' => $type,
            'stages' => $t->stages ?: [],
            'threshold_p95_ms' => $t->threshold_p95_ms,
            'threshold_error_pct' => $t->threshold_error_pct,
        ];

        return redirect()->route('stress-tests.create')
            ->withInput($input)
            ->with('success', 'Configuration copied. Review it and save it as a new test.');
    }
}
