<style>
    .st-nav a { display: block; padding: 12px 14px; border-radius: 10px; color: var(--text); text-decoration: none; font-size: 14px; font-weight: 500; }
    .st-nav a:hover { background: var(--primary-light); color: var(--primary); }
    .st-nav a.on { background: #E5E7EB; }
    .st-nav a.off { opacity: .5; cursor: not-allowed; }
</style>
@php
    $items = [
        'profile' => ['Profile', 'settings'],
        'general' => ['General', 'settings.general'],
        'notification' => ['Notification', 'settings.notifications'],
    ];
@endphp
<nav class="card st-nav">
    @foreach ($items as $key => [$label, $routeName])
        @if (Route::has($routeName))
            <a href="{{ route($routeName) }}" class="{{ $active === $key ? 'on' : '' }}">{{ $label }}</a>
        @else
            <a class="off" title="Segera tersedia">{{ $label }}</a>
        @endif
    @endforeach
</nav>
