@if ($test->total_requests !== null)
    <div style="margin:-6px 0 16px;">
        <a class="btn btn-secondary" style="padding:6px 12px; font-size:13px;" href="{{ route('stress-tests.export.csv', $test) }}">Export CSV</a>
    </div>
@endif
