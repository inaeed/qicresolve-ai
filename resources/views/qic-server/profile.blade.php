@php
    $account = auth()->user();
    $workspace = config('qic_ui.'.$qicRole);
    $roleLabels = [
        'project_owner' => 'Project Owner',
        'main_assy' => 'Main Assy',
        'auto_line' => 'Auto Line',
        'quality' => 'Quality',
    ];
    $roleLabel = $roleLabels[$account->role] ?? $account->role;
@endphp

<style>
    .qic-profile-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); gap: 16px; align-items: start; }
    .qic-profile-grid .qic-card { border-color: #d3e3e8; border-radius: 16px; box-shadow: 0 5px 14px rgb(18 56 75 / 6%); }
    .qic-profile-identity { text-align: center; background: linear-gradient(155deg, #e8f6f6, #fff 65%); }
    .qic-profile-avatar { display: grid; place-items: center; width: 76px; aspect-ratio: 1; margin: 0 auto 14px; border-radius: 50%; background: linear-gradient(125deg, #12384b, #08758a); color: white; font-size: 26px; font-weight: 700; }
    .qic-profile-name { overflow-wrap: anywhere; }
    .qic-profile-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 0; }
    .qic-profile-fields > div { padding: 10px 12px; border: 1px solid #dbe8eb; border-radius: 9px; background: #f6fafb; }
    .qic-profile-fields dt { color: #475569; font-size: 12px; }
    .qic-profile-fields dd { margin: 4px 0 0; font-weight: 600; overflow-wrap: anywhere; }
    .qic-workspace-settings { scroll-margin-top: 16px; }
    .qic-workspace-settings-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; align-items: start; }
    .qic-workspace-settings .qic-settings-panel { padding: 16px; border: 1px solid #d3e3e8; border-radius: 12px; background: #f6fafb; }
    .qic-workspace-settings .qic-settings-danger { margin-top: 18px; padding-top: 10px; border-top: 1px solid #d3e3e8; }
    .qic-workspace-settings summary { cursor: pointer; color: #a22929; }
    .dark .qic-workspace-settings .qic-settings-panel { background: #172b37; color: #edf8fa; border-color: #325463; }
    .dark .qic-workspace-settings summary { color: #ff9d9d; }
    @media (max-width: 760px) {
        .qic-workspace-settings-grid { grid-template-columns: minmax(0, 1fr); }
        .qic-profile-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 450px) {
        .qic-profile-fields { grid-template-columns: minmax(0, 1fr); }
    }
</style>

<div class="qic-profile-grid">
    <section class="qic-card qic-profile-identity" aria-label="Identitas akun">
        <div class="qic-profile-avatar" aria-hidden="true">{{ $account->initials() }}</div>
        <h2 class="qic-profile-name">{{ $account->name }}</h2>
        <span class="qic-badge info">{{ $roleLabel }}</span>
    </section>

    <section class="qic-card">
        <h2>Informasi Akun</h2>
        <dl class="qic-profile-fields">
            <div><dt>Nama lengkap</dt><dd>{{ $account->name }}</dd></div>
            <div><dt>Email</dt><dd>{{ $account->email }}</dd></div>
            <div><dt>Role akun</dt><dd>{{ $roleLabel }}</dd></div>
            <div><dt>Workspace aktif</dt><dd>{{ $workspace['label'] }}</dd></div>
        </dl>
        @if ($account->role === 'project_owner')
            <div class="qic-actions">
                <a class="qic-button qic-secondary" href="{{ route('dashboard', ['view' => 'workspaces']) }}">Ganti Workspace</a>
            </div>
        @endif
    </section>
</div>


<section class="qic-card qic-workspace-settings" id="pengaturan" aria-labelledby="qic-settings-title">
    <h2 id="qic-settings-title">Pengaturan Akun</h2>
    <div class="qic-workspace-settings-grid">
        <livewire:settings.profile />
        <livewire:settings.security />
        <livewire:settings.appearance />
    </div>
</section>
