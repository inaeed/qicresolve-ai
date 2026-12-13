@php
    $account = auth()->user();
    $workspaces = config('qic_ui');
    $requested = request()->query('workspace');
    $activeWorkspace = is_string($requested)
        && isset($workspaces[$requested])
        && $account->canAccessWorkspace(str_replace('-', '_', $requested))
        ? $requested
        : match ($account->role) {
            'main_assy' => 'main-assy',
            'auto_line' => 'auto-line',
            'quality' => 'quality',
            default => null,
        };
    $returnUrl = $activeWorkspace ? route($activeWorkspace.'.profile') : route('dashboard');
    $settingsParams = $activeWorkspace ? ['workspace' => $activeWorkspace] : [];
    $settingsTabs = ['profile.edit' => 'Profil', 'security.edit' => 'Keamanan', 'appearance.edit' => 'Tampilan'];
@endphp
<style>
    .qic-settings { min-height: 100vh; color: #15374a; background: #eef4f6; }
    .qic-settings-bar { background: linear-gradient(115deg, #102b40, #08758a); color: white; }
    .qic-settings-bar-inner { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; max-width: 1040px; margin: auto; padding: 14px 24px; }
    .qic-settings-bar a { color: white; text-decoration: underline; text-underline-offset: 3px; }
    .qic-settings-main { max-width: 1040px; margin: auto; padding: 24px; }
    .qic-settings-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .qic-settings-tabs a { border: 1px solid #c4dfe4; border-radius: 9px; background: white; color: #12384b; padding: 8px 13px; font-size: 14px; }
    .qic-settings-tabs [aria-current] { color: white; background: #0b6276; border-color: #0b6276; }
    .qic-settings-heading h1 { font-size: 25px; font-weight: 700; margin-bottom: 12px; }
    .qic-settings-panel { padding: clamp(16px, 3vw, 26px); border: 1px solid #d1e4e9; border-radius: 16px; box-shadow: 0 5px 15px rgb(18 56 75 / 6%); background: white; color: #15374a; }
    .qic-settings-danger { border-top: 1px solid #dbe8ec; padding-top: 12px; margin-top: 24px; }
    .qic-settings-danger summary { cursor: pointer; color: #a22929; }
    .dark .qic-settings { background: #111e28; color: #edf8fa; }
    .dark .qic-settings-panel, .dark .qic-settings-tabs a:not([aria-current]) { background: #172b37; color: #edf8fa; border-color: #325463; }
    .dark .qic-settings-danger summary { color: #ff9d9d; }
    @media (max-width: 600px) {
        .qic-settings-main, .qic-settings-bar-inner { padding-inline: 14px; }
    }
</style>
<div class="qic-settings">
    <header class="qic-settings-bar">
        <div class="qic-settings-bar-inner">
            <strong>QICResolve @if ($activeWorkspace) · {{ $workspaces[$activeWorkspace]['label'] }} @endif</strong>
            <a href="{{ $returnUrl }}">{{ $activeWorkspace ? 'Kembali ke Profil' : 'Kembali ke Dashboard' }}</a>
        </div>
    </header>
    <main class="qic-settings-main">
        <nav class="qic-settings-tabs" aria-label="Pengaturan akun">
            @foreach ($settingsTabs as $routeName => $label)
                <a href="{{ route($routeName, $settingsParams) }}" @if (request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @include('partials.settings-heading')
        {{ $slot }}
    </main>
</div>
