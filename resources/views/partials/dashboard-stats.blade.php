<style>
    .stat4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin: 24px 0; }
    .stat4 .card { display: flex; align-items: center; gap: 14px; }
    .stat4 .ic { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .stat4 .ic svg { width: 22px; height: 22px; }
</style>
<section class="stat4">
    <div class="card">
        <div class="ic" style="background:#DBEAFE; color:#3B82F6;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/></svg>
        </div>
        <div><div class="stat-label">Total Tests</div><div class="stat-number" style="margin-top:4px;">{{ $stats['total'] }}</div></div>
    </div>
    <div class="card">
        <div class="ic" style="background:#E0E7FF; color:#6366F1;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M10 8l6 4-6 4z"/></svg>
        </div>
        <div><div class="stat-label">Running Tests</div><div class="stat-number" style="margin-top:4px;">{{ $stats['running'] }}</div></div>
    </div>
    <div class="card">
        <div class="ic" style="background:#DCFCE7; color:#22C55E;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/></svg>
        </div>
        <div><div class="stat-label">Success Rate</div><div class="stat-number" style="margin-top:4px;">{{ $stats['success_rate'] !== null ? $stats['success_rate'] . '%' : '-' }}</div></div>
    </div>
    <div class="card">
        <div class="ic" style="background:#FEF3C7; color:#F59E0B;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <div><div class="stat-label">Avg Response Time</div><div class="stat-number" style="margin-top:4px;">{{ $stats['avg_response_time'] !== null ? $stats['avg_response_time'] . ' ms' : '-' }}</div></div>
    </div>
</section>
