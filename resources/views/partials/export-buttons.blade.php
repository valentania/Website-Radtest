@if ($test->total_requests !== null)
    <div style="margin:-6px 0 16px; display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn" style="padding:7px 14px; font-size:13px;" href="{{ route('stress-tests.export.csv', $test) }}">Export CSV</a>
        <a class="btn" style="padding:7px 14px; font-size:13px;" href="{{ route('stress-tests.export.pdf', $test) }}">Export PDF</a>
        <a class="btn" style="padding:7px 14px; font-size:13px;" href="{{ route('stress-tests.export.json', $test) }}">Export JSON</a>
    </div>
@endif
