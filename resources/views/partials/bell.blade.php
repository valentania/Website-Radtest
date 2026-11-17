@php
    $uid = auth()->id();
    $unread = \App\Models\AppNotification::where('user_id', $uid)->whereNull('read_at')->count();
    $items = \App\Models\AppNotification::where('user_id', $uid)->latest()->limit(8)->get();
    $colors = ['started' => '#3B82F6', 'completed' => '#22C55E', 'failed' => '#EF4444', 'stopped' => '#94A3B8'];
@endphp
<style>
    .bell { position: relative; }
    .bell summary { list-style: none; cursor: pointer; color: var(--text-muted); display: flex; position: relative; }
    .bell summary::-webkit-details-marker { display: none; }
    .bell .badge-n { position: absolute; top: -6px; right: -8px; background: var(--error); color: #fff; font-size: 10px; font-weight: 600; min-width: 17px; height: 17px; border-radius: 999px; display: flex; align-items: center; justify-content: center; padding: 0 4px; }
    .bell .panel { position: absolute; right: 0; top: 34px; width: 340px; max-width: 90vw; background: var(--card); border: 1px solid var(--border); border-radius: 14px; box-shadow: 0 12px 30px rgba(15,23,42,.15); z-index: 30; }
    .bell .ph { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--border); font-weight: 600; font-size: 14px; }
    .bell .ph button { background: none; border: 0; color: var(--primary); font: inherit; font-size: 12px; cursor: pointer; }
    .bell .it { display: flex; gap: 10px; padding: 12px 16px; border-bottom: 1px solid var(--border); text-decoration: none; color: var(--text); }
    .bell .it:hover { background: var(--bg); }
    .bell .it.un { background: #F0F7FF; }
    .bell .it i { width: 9px; height: 9px; border-radius: 50%; margin-top: 6px; flex-shrink: 0; }
    .bell .it strong { display: block; font-size: 13px; font-weight: 500; }
    .bell .it span { display: block; font-size: 12px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 250px; }
    .bell .em { padding: 28px 16px; text-align: center; font-size: 13px; color: var(--text-muted); }
</style>
<details class="bell">
    <summary title="Notifikasi">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        @if ($unread > 0)<span class="badge-n">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
    </summary>
    <div class="panel">
        <div class="ph">
            <span>Notifications</span>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.readall') }}" style="margin:0;">@csrf<button type="submit">Tandai semua dibaca</button></form>
            @endif
        </div>
        @forelse ($items as $n)
            <a class="it {{ $n->read_at ? '' : 'un' }}" href="{{ route('notifications.open', $n->id) }}">
                <i style="background: {{ $colors[$n->kind] ?? '#94A3B8' }};"></i>
                <div>
                    <strong>{{ $n->title }}</strong>
                    <span>{{ $n->message }}</span>
                    <span>{{ $n->created_at->diffForHumans() }}</span>
                </div>
            </a>
        @empty
            <div class="em">Belum ada notifikasi.</div>
        @endforelse
    </div>
</details>
