
@php
    $targets = $test->targets;
    $isMulti = is_array($targets) && count($targets) > 0;

    $names = [
        '200' => 'OK',
        '201' => 'Created',
        '204' => 'No Content',
        '301' => 'Moved Permanently',
        '302' => 'Found',
        '400' => 'Bad Request',
        '401' => 'Unauthorized',
        '403' => 'Forbidden',
        '404' => 'Not Found',
        '405' => 'Method Not Allowed',
        '429' => 'Rate Limited',
        '500' => 'Server Error',
        '502' => 'Bad Gateway',
        '503' => 'Service Unavailable',
        '504' => 'Gateway Timeout',
        'Error' => 'Connection error / timeout',
        'other' => 'Other codes',
    ];

    $targetStats = [];

    if ($isMulti) {
        foreach ($targets as $index => $target) {
            $path = storage_path(
                'app/jmeter/test-' . (int) $test->id .
                '/target-' . ($index + 1) . '/result.jtl'
            );

            $targetStats[] = [
                'url' => $target['url'] ?? 'Target ' . ($index + 1),
                'method' => $target['method'] ?? 'GET',
                'stats' => \App\Services\JtlStats::forPath($path, (int) $test->id),
            ];
        }
    } else {
        $st = $test->total_requests !== null
            ? \App\Services\JtlStats::forTest($test)
            : null;
    }
@endphp

@if ($isMulti)
    @foreach ($targetStats as $index => $target)
        @php($st = $target['stats'])

        <section class="card" style="margin-top:24px;">
            <h2 class="h2">Target {{ $index + 1 }} Statistics</h2>

            <p style="word-break:break-all;">
                <strong>{{ $target['method'] }}</strong>
                {{ $target['url'] }}
            </p>

            @if ($st)
                <h3 class="h2" style="margin-top:20px;">Response Time Percentiles</h3>

                <div class="result-grid">
                    <div>
                        <div class="stat-label">Min</div>
                        <div class="stat-number">{{ $st['min'] }} ms</div>
                    </div>

                    @foreach ($st['p'] as $pct => $ms)
                        <div>
                            <div class="stat-label">p{{ $pct }}</div>
                            <div class="stat-number">{{ $ms }} ms</div>
                        </div>
                    @endforeach
                </div>

                <h3 class="h2" style="margin-top:24px;">Status Code Breakdown</h3>

                <div class="table-wrap">
                    <table class="table" style="margin-top:0;">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Meaning</th>
                                <th>Requests</th>
                                <th>Share</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($st['codes'] as $code => $n)
                                <tr>
                                    <td><strong>{{ $code }}</strong></td>
                                    <td>{{ $names[(string) $code] ?? '-' }}</td>
                                    <td>{{ number_format($n) }}</td>
                                    <td>{{ round($n / $st['total'] * 100, 2) }}%</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>No detailed statistics available for this target.</p>
            @endif
        </section>
    @endforeach
@else
    @if ($st)
        @include('partials.threshold-result')
        @include('partials.auth-summary')
        @include('partials.stage-profile')
        @include('partials.mode-note')
        @include('partials.baseline-card')
        @include('partials.event-log')

        <section class="card" style="margin-top:24px;">
            <h2 class="h2">Response Time Percentiles</h2>

            <div class="result-grid">
                <div>
                    <div class="stat-label">Min</div>
                    <div class="stat-number">{{ $st['min'] }} ms</div>
                </div>

                @foreach ($st['p'] as $pct => $ms)
                    <div>
                        <div class="stat-label">p{{ $pct }}</div>
                        <div class="stat-number">{{ $ms }} ms</div>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card" style="margin-top:24px;">
            <h2 class="h2">Status Code Breakdown</h2>

            <div class="table-wrap">
                <table class="table" style="margin-top:0;">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Meaning</th>
                            <th>Requests</th>
                            <th>Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($st['codes'] as $code => $n)
                            <tr>
                                <td><strong>{{ $code }}</strong></td>
                                <td>{{ $names[(string) $code] ?? '-' }}</td>
                                <td>{{ number_format($n) }}</td>
                                <td>{{ round($n / $st['total'] * 100, 2) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endif
