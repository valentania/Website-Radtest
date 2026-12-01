@if (! empty($test->stages))
    @php $prevTarget = 0; @endphp
    <section class="card" style="margin-top:24px;">
        <h2 class="h2">Load Profile
            @if ($test->test_type)
                <span class="badge badge-running" style="margin-left:8px;">{{ ucfirst($test->test_type) }}</span>
            @endif
        </h2>
        <div class="table-wrap">
            <table class="table" style="margin-top:0;">
                <thead><tr><th>Stage</th><th>From</th><th>To</th><th>Duration</th></tr></thead>
                <tbody>
                    @foreach ($test->stages as $i => $s)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $prevTarget }} users</td>
                            <td>{{ (int) $s['target'] }} users</td>
                            <td>{{ (int) $s['duration'] }} s</td>
                        </tr>
                        @php $prevTarget = (int) $s['target']; @endphp
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
