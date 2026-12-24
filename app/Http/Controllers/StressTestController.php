<?php

namespace App\Http\Controllers;

use App\Models\StressTest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StressTestController extends Controller
{
    public function index()
    {
        $tests = auth()->user()->stressTests()->latest()->get();

        $completed = $tests->where('status', 'completed');
        $failed = $tests->where('status', 'failed');
        $finishedCount = $completed->count() + $failed->count();

        $todayTests = $tests->filter(fn ($t) => $t->created_at->isToday());
        $todayWithResult = $todayTests->whereNotNull('total_requests');

        $withResult = $tests->whereNotNull('total_requests');
        $reqTotal = (int) $withResult->sum('total_requests');
        $reqOk = (int) $withResult->sum('successful_requests');
        $weightedSum = $withResult->sum(fn ($t) => (float) $t->avg_response_time_ms * (int) $t->total_requests);

        $stats = [
            'total' => $tests->count(),
            'running' => $tests->where('status', 'running')->count(),
            'today' => $todayTests->count(),
            'requests_today' => $todayWithResult->count() > 0
                ? $todayWithResult->sum('total_requests')
                : null,
            'success_rate' => $reqTotal > 0
                ? round(($reqOk / $reqTotal) * 100, 1)
                : null,
            'failed_rate' => $reqTotal > 0
                ? round((($reqTotal - $reqOk) / $reqTotal) * 100, 1)
                : null,
            'avg_response_time' => $reqTotal > 0
                ? round($weightedSum / $reqTotal, 2)
                : null,
        ];

        $statusColors = [
            'completed' => '#22C55E',
            'running' => '#3B82F6',
            'failed' => '#EF4444',
            'pending' => '#F59E0B',
            'stopped' => '#94A3B8',
        ];

        $total = $tests->count();
        $statusCounts = [];
        $parts = [];
        $acc = 0;

        foreach ($statusColors as $status => $color) {
            $count = $tests->where('status', $status)->count();
            $statusCounts[$status] = ['count' => $count, 'color' => $color];

            if ($count > 0) {
                $start = round($acc, 2);
                $acc += ($count / $total) * 100;
                $parts[] = $color . ' ' . $start . '% ' . round($acc, 2) . '%';
            }
        }

        $donut = $total > 0 ? implode(', ', $parts) : null;
        $recentTests = $tests->take(5);

        $done = $tests->whereNotNull('total_requests');
        $okTests = $done->filter(fn ($t) => (int) $t->successful_requests > 0);

        $peak = $okTests->sortByDesc(fn ($t) => (float) $t->throughput)->first();
        $slow = $done->sortByDesc(fn ($t) => (float) $t->max_response_time_ms)->first();
        $maxUsers = $done->sortByDesc('virtual_users')->first();

        $insight = [
            'peak' => $peak ? ['value' => (float) $peak->throughput, 'test' => $peak] : null,
            'slowest' => $slow ? ['value' => (float) $slow->max_response_time_ms, 'test' => $slow] : null,
            'avg_throughput' => $okTests->count() > 0
                ? ['value' => round($okTests->avg(fn ($t) => (float) $t->throughput), 2), 'count' => $okTests->count()]
                : null,
            'max_users' => $maxUsers ? ['value' => (int) $maxUsers->virtual_users, 'test' => $maxUsers] : null,
        ];

        $dashTest = $tests->where('status', 'completed')->first();
        $dashSeries = null;

        if ($dashTest) {
            try {
                $dashSeries = \App\Services\JtlTimeSeries::fromFile(
                    storage_path('app/jmeter/test-' . (int) $dashTest->id . '/result.jtl')
                );
            } catch (\Throwable $e) {
                $dashSeries = null;
            }
        }

        return view('dashboard', compact('tests', 'recentTests', 'stats', 'statusCounts', 'donut', 'insight', 'dashTest', 'dashSeries'));

    }

    public function history(Request $request)
    {
        $allowed = ['pending', 'running', 'completed', 'failed', 'stopped'];
        $status = in_array($request->query('status'), $allowed, true)
            ? $request->query('status')
            : null;

        $query = auth()->user()->stressTests()->latest();

        if ($status) {
            $query->where('status', $status);
        }

        $tests = $query->get();

        $counts = auth()->user()->stressTests()->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('history', [
            'tests' => $tests,
            'status' => $status,
            'counts' => $counts,
            'allCount' => $counts->sum(),
            'statuses' => $allowed,
        ]);
    }

    public function show(StressTest $stressTest)
{
    Gate::authorize('view', $stressTest);

    $series = null;
    $targetSeries = [];

    if (in_array($stressTest->status, ['completed', 'stopped'], true)) {
        $basePath = storage_path('app/jmeter/test-' . (int) $stressTest->id);

        try {
            if (is_array($stressTest->targets) && count($stressTest->targets) > 0) {
                foreach ($stressTest->targets as $index => $target) {
                    $jtl = $basePath . '/target-' . ($index + 1) . '/result.jtl';

                    $targetSeries[] = [
                        'url' => $target['url'] ?? 'Target ' . ($index + 1),
                        'method' => $target['method'] ?? 'GET',
                        'series' => \App\Services\JtlTimeSeries::fromFile($jtl),
                    ];
                }
            } else {
                $series = \App\Services\JtlTimeSeries::fromFile(
                    $basePath . '/result.jtl'
                );
            }
        } catch (\Throwable $e) {
            $series = null;
            $targetSeries = [];
        }
    }

    return view('stress-tests.show', [
        'test' => $stressTest,
        'series' => $series,
        'targetSeries' => $targetSeries,
    ]);
}

    public function create()
    {
        return view('stress-tests.create', ['defaults' => \App\Http\Controllers\SettingsController::defaultsFor(auth()->user())]);
    }

    public function store(Request $request)
{
    $modeUrl = $request->input('url_mode', 'single');

    if (! in_array($modeUrl, ['single', 'multi'], true)) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'url_mode' => 'Invalid URL mode.',
        ]);
    }

    // Bersihkan parameter dan header kosong pada setiap target.
    if ($modeUrl === 'multi') {
        $targets = (array) $request->input('targets', []);

        foreach ($targets as $i => $target) {
            if (! is_array($target)) {
                continue;
            }

            $targets[$i]['params'] = collect($target['params'] ?? [])
                ->filter(fn ($p) => is_array($p) && trim((string) ($p['name'] ?? '')) !== '')
                ->values()->all();

            $targets[$i]['headers'] = collect($target['headers'] ?? [])
                ->filter(fn ($h) => is_array($h) && trim((string) ($h['name'] ?? '')) !== '')
                ->values()->all();
        }

        $request->merge(['targets' => $targets]);
    } else {
        $params = collect($request->input('params', []))
            ->filter(fn ($p) => is_array($p) && trim((string) ($p['name'] ?? '')) !== '')
            ->values()->all();

        $headers = collect($request->input('headers', []))
            ->filter(fn ($h) => is_array($h) && trim((string) ($h['name'] ?? '')) !== '')
            ->values()->all();

        $request->merge([
            'params' => $params,
            'headers' => $headers,
        ]);
    }

    $rules = [
        'name' => ['required', 'string', 'max:255'],
        'url_mode' => ['required', 'in:single,multi'],
        'virtual_users' => [
            'required', 'integer', 'min:1',
            'max:' . (int) config('engine.max_virtual_users'),
        ],
        'ramp_up_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
        'duration_seconds' => [
            'required', 'integer', 'min:1',
            'max:' . (int) config('engine.max_duration_seconds'),
        ],
        'threshold_p95_ms' => ['nullable', 'integer', 'min:1', 'max:60000'],
        'threshold_error_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        'warmup_seconds' => ['nullable', 'integer', 'min:0', 'max:60'],
        'mode' => ['nullable', 'in:vu,rate'],
        'think_min_ms' => ['nullable', 'integer', 'min:0', 'max:60000'],
        'think_max_ms' => ['nullable', 'integer', 'min:0', 'max:60000'],
        'test_type' => ['nullable', 'in:smoke,average,stress,spike,soak,breakpoint,custom'],
        'stages' => ['nullable', 'array', 'max:20'],
        'stages.*.duration' => ['required', 'integer', 'min:1', 'max:300'],
        'stages.*.target' => ['required', 'integer', 'min:0', 'max:100'],
        'request_rate' => ['nullable', 'integer', 'min:1', 'max:1000'],
    ];

    if ($modeUrl === 'single') {
        $rules += [
            'target_url' => ['required', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'method' => ['required', 'in:GET,POST'],
            'auth_type' => ['nullable', 'in:none,bearer'],
            'auth_token' => ['nullable', 'required_if:auth_type,bearer', 'string', 'max:2000'],
            'cookie' => ['nullable', 'string', 'max:4000'],
            'headers' => ['nullable', 'array', 'max:10'],
            'headers.*.name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'headers.*.value' => ['nullable', 'string', 'max:1000'],
            'params' => ['nullable', 'array', 'max:20'],
            'params.*.name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.\-\[\]]+$/'],
            'params.*.value' => ['nullable', 'string', 'max:500'],
            'body_type' => ['nullable', 'in:json,text'],
            'request_body' => ['nullable', 'string', 'max:10000'],
        ];
    } else {
        $rules += [
            'targets' => ['required', 'array', 'min:1', 'max:5'],
            'targets.*.url' => ['required', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'targets.*.method' => ['required', 'in:GET,POST'],
            'targets.*.params' => ['nullable', 'array', 'max:20'],
            'targets.*.params.*.name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_.\-\[\]]+$/'],
            'targets.*.params.*.value' => ['nullable', 'string', 'max:500'],
            'targets.*.request_body' => ['nullable', 'string', 'max:10000'],
            'targets.*.body_type' => ['nullable', 'in:json,text'],
            'targets.*.auth_type' => ['nullable', 'in:none,bearer'],
            'targets.*.auth_token' => ['nullable', 'string', 'max:2000'],
            'targets.*.cookie' => ['nullable', 'string', 'max:4000'],
            'targets.*.headers' => ['nullable', 'array', 'max:10'],
            'targets.*.headers.*.name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'targets.*.headers.*.value' => ['nullable', 'string', 'max:1000'],
        ];
    }

    $validated = $request->validate($rules);

    // Validasi konfigurasi khusus setiap target Multi-URL.
    $reserved = [
        'host', 'content-length', 'connection',
        'transfer-encoding', 'authorization', 'cookie',
    ];

    $normalizedTargets = [];

    if ($modeUrl === 'multi') {
        foreach ($validated['targets'] as $index => $target) {
            $method = $target['method'];

            $body = trim((string) ($target['request_body'] ?? ''));
            $bodyType = $target['body_type'] ?? 'json';

            if ($method !== 'POST' || $body === '') {
                $body = null;
                $bodyType = null;
            } elseif ($bodyType === 'json') {
                json_decode($body);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "targets.$index.request_body" => 'Request body bukan JSON yang valid.',
                    ]);
                }
            }

            $headers = [];

            foreach ((array) ($target['headers'] ?? []) as $header) {
                $headerName = trim((string) ($header['name'] ?? ''));

                if ($headerName === '') {
                    continue;
                }

                if (in_array(strtolower($headerName), $reserved, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        "targets.$index.headers" => "Header '{$headerName}' tidak boleh digunakan. Gunakan field Authorization atau Cookie.",
                    ]);
                }

                $headers[] = [
                    'name' => $headerName,
                    'value' => str_replace(["\r", "\n"], '', (string) ($header['value'] ?? '')),
                ];
            }

            $authType = $target['auth_type'] ?? 'none';
            $authToken = trim((string) ($target['auth_token'] ?? ''));

            if ($authType === 'bearer' && $authToken === '') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "targets.$index.auth_token" => 'Bearer token wajib diisi.',
                ]);
            }

            $normalizedTargets[] = [
                'url' => $target['url'],
                'method' => $method,
                'params' => array_values($target['params'] ?? []),
                'request_body' => $body,
                'body_type' => $bodyType,
                'auth_type' => $authType,
                'auth_token' => $authType === 'bearer'
                    ? str_replace(["\r", "\n"], '', $authToken)
                    : null,
                'cookie' => str_replace(
                    ["\r", "\n"],
                    '',
                    trim((string) ($target['cookie'] ?? ''))
                ) ?: null,
                'headers' => $headers ?: null,
            ];
        }

        // Kolom lama tetap diisi untuk kompatibilitas.
        $firstTarget = $normalizedTargets[0];

        $validated['target_url'] = $firstTarget['url'];
        $validated['method'] = $firstTarget['method'];
        $validated['targets'] = $normalizedTargets;

        $validated['request_params'] = null;
        $validated['request_body'] = null;
        $validated['body_type'] = null;
        $validated['headers'] = null;
        $validated['auth_type'] = 'none';
        $validated['auth_type_token'] = null;
        $validated['cookie_value'] = null;
    } else {
        // Proses Single URL lama.
        $validated['request_params'] = ! empty($validated['params'])
            ? $validated['params'] : null;

        unset($validated['params']);

        if (
            $validated['method'] !== 'POST'
            || trim((string) ($validated['request_body'] ?? '')) === ''
        ) {
            $validated['request_body'] = null;
            $validated['body_type'] = null;
        } else {
            $validated['body_type'] = $validated['body_type'] ?? 'json';

            if ($validated['body_type'] === 'json') {
                json_decode($validated['request_body']);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'request_body' => 'Request body bukan JSON yang valid.',
                    ]);
                }
            }
        }

        $headers = [];

        foreach ((array) ($validated['headers'] ?? []) as $header) {
            $headerName = trim((string) ($header['name'] ?? ''));

            if ($headerName === '') {
                continue;
            }

            if (in_array(strtolower($headerName), $reserved, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'headers' => "Header '{$headerName}' tidak boleh digunakan. Gunakan field Authorization atau Cookie.",
                ]);
            }

            $headers[] = [
                'name' => $headerName,
                'value' => str_replace(["\r", "\n"], '', (string) ($header['value'] ?? '')),
            ];
        }

        $validated['headers'] = $headers ?: null;
        $validated['auth_type'] = $validated['auth_type'] ?? 'none';
        $validated['auth_type_token'] = $validated['auth_type'] === 'bearer'
            ? str_replace(["\r", "\n"], '', trim((string) ($validated['auth_token'] ?? '')))
            : null;

        $validated['cookie_value'] = str_replace(
            ["\r", "\n"],
            '',
            trim((string) ($validated['cookie'] ?? ''))
        ) ?: null;

        unset($validated['auth_token'], $validated['cookie']);
        $validated['targets'] = null;
    }

    // Validasi think time.
    $tmin = $validated['think_min_ms'] ?? null;
    $tmax = $validated['think_max_ms'] ?? null;

    if ($tmin !== null && $tmax !== null && (int) $tmax < (int) $tmin) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'think_max_ms' => 'Maximum think time must be greater than or equal to the minimum.',
        ]);
    }

    if ($tmin === null && $tmax === null) {
        $validated['think_min_ms'] = null;
        $validated['think_max_ms'] = null;
    } else {
        $validated['think_min_ms'] = (int) ($tmin ?? 0);
        $validated['think_max_ms'] = (int) ($tmax ?? $tmin);
    }

    // Normalisasi stages.
    if (! empty($validated['stages'])) {
        $stages = array_values(array_map(
            fn ($stage) => [
                'duration' => (int) $stage['duration'],
                'target' => (int) $stage['target'],
            ],
            $validated['stages']
        ));

        $total = array_sum(array_column($stages, 'duration'));
        $peak = max(array_column($stages, 'target'));

        if (
            $total > (int) config('engine.max_duration_seconds')
            || $peak < 1
            || $peak > (int) config('engine.max_virtual_users')
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'stages' => 'Total duration atau peak Virtual Users melebihi batas konfigurasi.',
            ]);
        }

        $validated['stages'] = $stages;
        $validated['duration_seconds'] = $total;
        $validated['virtual_users'] = $peak;
        $validated['ramp_up_seconds'] = 0;
        $validated['request_rate'] = null;
    } else {
        $validated['stages'] = null;
        $validated['test_type'] = null;
    }

    $validated['mode'] = $validated['mode'] ?? 'vu';

    if (! empty($validated['stages'])) {
        $validated['mode'] = 'vu';
    }

    if ($validated['mode'] === 'rate') {
        if (empty($validated['request_rate'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'request_rate' => 'Arrival-Rate mode membutuhkan Request Rate.',
            ]);
        }

        $validated['think_min_ms'] = null;
        $validated['think_max_ms'] = null;
    }

    $validated['warmup_seconds'] = ($validated['warmup_seconds'] ?? null) ?: null;

    if (! empty($validated['stages'])) {
        $validated['warmup_seconds'] = null;
    }

    // Environment hanya digunakan pada Single URL.
    if ($modeUrl === 'single' && $request->filled('environment_id')) {
        $env = \App\Models\Environment::where('user_id', $request->user()->id)
            ->find((int) $request->input('environment_id'));

        if (
            $env && $env->token
            && ($validated['auth_type'] ?? 'none') === 'none'
            && empty($validated['cookie_value'])
        ) {
            $validated['auth_type'] = 'bearer';
            $validated['auth_type_token'] = $env->token;
        }
    }

    unset($validated['url_mode'], $validated['environment_id']);

    $validated['status'] = 'pending';
    $validated['user_id'] = $request->user()->id;

    $test = StressTest::create($validated);

    return redirect()
        ->route('stress-tests.show', $test)
        ->with('success', 'Stress test configuration saved successfully.');
}
}
