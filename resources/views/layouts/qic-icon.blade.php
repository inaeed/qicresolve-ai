<svg class="qic-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none"
    stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    @switch($icon)
        @case('dashboard')
            <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
            @break
        @case('create')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('sla')
        @case('tracking')
        @case('history')
            <circle cx="12" cy="12" r="9"/>
            <path d="M12 7v5l3 2"/>
            @break
        @case('notifications')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 8-3 8h18s-3-1-3-8M10 20h4"/>
            @break
        @case('profile')
            <circle cx="12" cy="8" r="3"/>
            <path d="M5 20v-2a7 7 0 0 1 14 0v2"/>
            @break
        @case('assignments')
        @case('switch')
            <path d="M4 8h16l-4-4M20 16H4l4 4"/>
            @break
        @case('responses')
        @case('reviews')
            <path d="M4 4h16v12H9l-5 4zM8 9h8m-8 3h5"/>
            @break
        @case('ai')
            <path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5z"/>
            @break
        @case('reports')
            <path d="M4 4v16h16M8 16v-4m4 4V8m4 8V5"/>
            @break
        @case('master')
            <ellipse cx="12" cy="5" rx="8" ry="3"/>
            <path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>
            @break
        @case('settings')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            <path d="M8 4v4m8 2v4m-6 2v4"/>
            @break
        @case('logout')
            <path d="M10 4H4v16h6m4-12 4 4-4 4m-5-4h9"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('expand')
            <path d="M3 5h18v14H3zM9 5v14m4-10 3 3-3 3"/>
            @break
        @default
            <path d="M5 4h14v16H5zM8 8h8m-8 4h8m-8 4h5"/>
    @endswitch
</svg>
