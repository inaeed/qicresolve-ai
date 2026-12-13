<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $qicTitle ?? 'Workspace' }} · QICResolve</title>
    @if (($qicPage ?? '') === 'profile')
        @livewireStyles
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
    .qic-workspace-surface {
        --qic-panel: #fffefa;
        padding: clamp(12px, 2vw, 24px);
        background: linear-gradient(135deg, #e8efeb, #f2f0e8);
        border: 1px solid #d9e2db;
        border-radius: 22px;
    }
    .qic-workspace-surface .qic-card {
        background: var(--qic-panel); border-color: #dce5df; border-radius: 16px;
        box-shadow: 0 5px 13px rgb(18 56 75 / 8%), inset 0 1px white;
    }
    .qic-workspace-surface > :last-child { margin-bottom: 0; }
    .qic-issue-pages { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-top: 14px; }
    .qic-app {
        --qic-sidebar-width: 64px;
    }

    .qic-app:has(.qic-sidebar.is-expanded) {
        --qic-sidebar-width: 254px;
    }

    .qic-app .qic-sidebar {
        inset: 0 auto 0 0;
        width: var(--qic-sidebar-width);
        border-right: 1px solid rgba(71, 221, 255, 0.22);
        padding: 10px 8px;
        gap: 10px;
        background: linear-gradient(165deg, #0b263b 0%, #071827 45%, #040c19 100%);
        box-shadow: 8px 0 30px rgba(4, 12, 25, 0.18);
        scrollbar-width: none;
    }

    .qic-app .qic-shell {
        min-width: 0;
        margin-left: var(--qic-sidebar-width);
    }

    .qic-sidebar .qic-brand,
    .qic-sidebar .qic-nav-item {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 44px;
        padding: 8px 11px;
        border: 1px solid transparent;
        border-radius: 12px;
        background: transparent;
        color: #d4e6ef;
        text-align: left;
        text-decoration: none;
        font-size: 13px;
        line-height: 1.3;
        width: 100%;
    }

    .qic-sidebar .qic-brand-mark {
        flex: 0 0 24px;
        height: 30px;
        font-size: 20px;
        border: 1px solid rgba(104, 228, 255, 0.45);
        box-shadow: 0 0 20px rgba(32, 197, 255, 0.16);
    }

    .qic-sidebar .qic-nav-item:hover {
        color: white;
        background: #234657;
    }

    .qic-app aside.qic-sidebar .qic-nav-item[aria-current="page"] {
        color: #d7f7f5 !important;
        background: linear-gradient(100deg, #12384bcc, #008da655) !important;
        border-color: #3bc3ca;
        box-shadow: inset 3px 0 0 #68e4ff;
    }

    .qic-sidebar .qic-nav-item:focus-visible,
    .qic-sidebar .qic-brand:focus-visible {
        outline: 2px solid #a7efe4;
        outline-offset: -2px;
    }

    .qic-app .qic-shell .qic-topbar {
        background: linear-gradient(110deg, #0b263b, #12384b 55%, #086274);
        color: #fff;
        border-bottom-color: #2b6875;
    }
    .qic-app .qic-topbar .qic-muted { color: #fff; }
    .qic-app .qic-topbar :is(.qic-user, .qic-notification-link, .qic-menu.qic-secondary) {
        color: #fff !important;
        background: rgb(255 255 255 / 10%);
        border: 1px solid rgb(255 255 255 / 25%);
    }
    .qic-app .qic-topbar :is(.qic-user, .qic-notification-link, .qic-menu.qic-secondary):hover {
        background: rgb(255 255 255 / 18%);
    }
    .qic-app .qic-topbar :is(a, button):focus-visible {
        outline: 2px solid #c1f2f2;
        outline-offset: 2px;
    }

    .qic-topbar .qic-topbar-account { display: flex; align-items: center; gap: 12px; margin-inline-start: auto; }
    .qic-topbar .qic-notification-link { position: relative; display: grid; place-items: center; width: 44px; height: 44px; flex: 0 0 44px; border-radius: 10px; background: #edf6f7; color: #12384b; }
    .qic-unread-count { position: absolute; top: -4px; inset-inline-end: -4px; min-width: 19px; padding: 1px 4px; border-radius: 999px; background: #b91c1c; color: white; text-align: center; font-size: 10px; font-weight: 700; }

    .qic-nav-icon {
        width: 20px;
        height: 20px;
        flex: 0 0 20px;
    }

    .qic-sidebar .qic-sidebar-end {
        gap: 4px;
        padding: 8px 0 0;
        border-top: 1px solid #365768;
    }

    .qic-sidebar-tooltip {
        position: fixed;
        z-index: 1001;
        transform: translateY(-50%);
        pointer-events: none;
        padding: 6px 10px;
        border: 1px solid #286273;
        border-radius: 7px;
        background: #0b263b;
        color: #edf9ff;
        font-size: 12px;
        font-weight: 600;
        box-shadow: 0 4px 12px rgb(4 12 25 / 20%);
    }

    .qic-app .qic-sidebar-close {
        display: none;
    }

    @media (min-width: 761px) {
        .qic-sidebar:not(.is-expanded) .qic-nav-label {
            display: none;
        }

        .qic-sidebar:not(.is-expanded) :is(.qic-brand, .qic-nav-item) {
            justify-content: center;
            padding-inline: 0;
        }
    }

    @media (max-width: 760px) {
        .qic-app .qic-shell {
            margin-left: 0;
        }

        .qic-app .qic-sidebar {
            display: none;
            position: fixed;
            width: min(280px, 85vw);
            padding-inline: 14px;
            max-height: none;
            z-index: 1000;
        }

        .qic-app .qic-sidebar.is-open {
            display: flex;
        }

        .qic-app .qic-sidebar-close {
            display: flex;
        }

        .qic-app .qic-sidebar-expand {
            display: none;
        }

        .qic-topbar .qic-menu {
            flex-shrink: 0;
            padding: 10px;
        }
    }
/* Identitas role: terpisah dari logo dan daftar menu. */
.qic-app .qic-sidebar .qic-role-label {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    flex-shrink: 0;

    margin: 8px 0 18px;
    padding: 20px 10px;
    text-align: center;

    font-size: 17px;
    font-weight: 700;
    line-height: 1.4;
    color: #edfaff;

    border: 1px solid rgba(104, 228, 255, 0.16);
    border-radius: 14px;
    background: radial-gradient(
        ellipse at center,
        rgba(27, 137, 174, 0.18),
        rgba(7, 24, 39, 0.3) 75%
    );
}

.qic-app .qic-sidebar .qic-role-label small {
    display: block;
    margin-top: 6px;
    color: #a6c9da;
    font-size: 11px;
    font-weight: 400;
    line-height: 1.5;
}

/* Titik cahaya menyebar di belakang tulisan. */
.qic-app .qic-sidebar .qic-role-label::before,
.qic-app .qic-sidebar .qic-role-label::after {
    content: "";
    position: absolute;
    z-index: -1;
    inset: 0;
    pointer-events: none;

    background:
        radial-gradient(circle at 15% 30%, #8cefff 0 1px, transparent 3px),
        radial-gradient(circle at 80% 25%, #68e4ff 0 1px, transparent 3px),
        radial-gradient(circle at 25% 80%, #68e4ff 0 1px, transparent 3px),
        radial-gradient(circle at 88% 72%, #a5f4ff 0 1px, transparent 3px),
        radial-gradient(circle at 50% 50%, #38cfff22, transparent 65%);

    animation: qic-role-bloom 5s ease-in-out infinite;
}

.qic-app .qic-sidebar .qic-role-label::after {
    transform: rotate(180deg);
    animation-delay: -2.5s;
}

@keyframes qic-role-bloom {
    0%, 100% {
        opacity: 0.25;
        scale: 0.85;
    }

    50% {
        opacity: 0.85;
        scale: 1.12;
    }
}

/* Ruang lebih hemat pada layar pendek. */
@media (max-height: 740px) {
    .qic-app .qic-sidebar .qic-role-label {
        margin: 5px 0 12px;
        padding: 14px 8px;
        font-size: 16px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .qic-app .qic-sidebar .qic-role-label::before,
    .qic-app .qic-sidebar .qic-role-label::after {
        animation: none;
        opacity: 0.5;
    }
}
    </style>

{{-- Tema bersama dimuat setelah gaya halaman. --}}
<style>
/* Tema bersama QICResolve — navy–teal. */
:root{--qic-navy:#12384b;--qic-teal:#008da6;--qic-gradient:linear-gradient(100deg,#12384b,#008da6);--qic-gradient-light:linear-gradient(100deg,#c7f2f0,#65d8dd)}
.qic-app{--q-primary:#08758a;--q-ink:#081d3b}
.qic-app .qic-button:not(.qic-secondary){background:var(--qic-gradient);border-color:#08758a;color:white!important}
.qic-app .qic-button:not(.qic-secondary):hover{background:linear-gradient(100deg,#0b2c3c,#00798e)}
.qic-app .qic-secondary{color:#08758a!important;border-color:#08758a}
.qic-app .qic-secondary:hover{background:#edf8f8}
.qic-app .qic-badge.info{color:#08677a;background:#e0f3f5}
.qic-app .qic-timeline li:before{background:var(--qic-gradient)}
.qic-app progress{accent-color:#08758a}
.qic-app progress::-webkit-progress-value{background:var(--qic-gradient)}
.qic-app progress::-moz-progress-bar{background:var(--qic-gradient)}
.qic-app #workspace .qic-on-dark,
.qic-app #workspace .qic-on-dark :is(h1,h2,h3,p,strong,small,.qic-muted,a:not(.qic-button):not(.qic-badge)) {
    color: #fff !important;
    -webkit-text-fill-color: currentColor !important;
}
.qic-app #workspace .qic-on-dark :is(h1,h2,h3,a:not(.qic-button):not(.qic-badge)) {
    background-image: none !important;
}
/* Gradasi hanya untuk teks; warna SVG tetap memakai currentColor yang terbaca. */
@supports(background-clip:text){
.qic-app #workspace :is(h1,h2,h3):not(.qic-on-dark *),
.qic-app #workspace a:not(.qic-button):not(.qic-badge):not(.qic-on-dark *),
.qic-app :is(.qic-demo strong,.qic-link-button,.qic-workflow strong),
.ql-card h1,.ql-brand span,.ql-link,.ql-home,
.lp :is(.lp-accent,.lp-brand span,.lp-number,.lp-title,.lp-roles-heading h2,.lp-role-card h3,.lp-feature h3){
color:#08758a!important;background-image:var(--qic-gradient)!important;background-clip:text!important;-webkit-background-clip:text!important;-webkit-text-fill-color:transparent!important}
/* Variante claire sur les surfaces sombres. */
.qic-app .qic-sidebar :is(.qic-brand-mark,.qic-role-label),
.master-page :is(.master-brand span,.master-intro h1 span,.master-enter,.master-eyebrow,.master-hub p),
.ql-visual .ql-eyebrow,.lp-panel h2 span{
color:#8bdcde!important;background-image:var(--qic-gradient-light)!important;background-clip:text!important;-webkit-background-clip:text!important;-webkit-text-fill-color:transparent!important}
}
.ql-submit{background:var(--qic-gradient)!important;border-color:#08758a!important}
.ql-lock,.ql-input>svg,.ql-toggle{color:#426e7c!important}
.ql-link,.ql-home{color:#08758a}
.lp-btn:not(.secondary){background:var(--qic-gradient)!important;border-color:#08758a!important}
.lp-btn.secondary{color:#08758a!important;border-color:#3a95a5!important}
.lp-icon{color:#126477!important}
.lp-panel h2{color:#f5fbfc}
.lp-metric>svg{color:#83d6dc}
.lp-panel-label{color:#a4d8dd}
.lp .lp-site-footer .lp-brand span{color:#8bdce0!important;background-image:none!important;-webkit-text-fill-color:#8bdce0!important}
.master-page .master-card small{color:#9ed7d8!important}
.master-page .master-link{color:#addcdb!important}
@media(forced-colors:active){[class]{-webkit-text-fill-color:currentColor!important;background-image:none!important}}

</style>
<style>
/* Nama merek pada sidebar gelap: navy–teal dengan pangkal yang tetap terbaca. */
.qic-app .qic-sidebar .qic-brand-name{display:inline-block;color:#6bd6dc;background-image:linear-gradient(100deg,#85afc0 0%,#44c1ca 60%,#08a4b8 100%);background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent}
.qic-app .qic-badge{background-image:none!important;-webkit-text-fill-color:currentColor!important}
.qic-app :is(.qic-badge.warning,.qic-badge-warning){color:#854d0e;background:#fef3c7;border:1px solid #fde68a}
.qic-app :is(.qic-badge.success,.qic-badge-success){color:#166534;background:#dcfce7;border:1px solid #bbf7d0}
.qic-app :is(.qic-badge.danger,.qic-badge-danger){color:#991b1b;background:#fee2e2;border:1px solid #fecaca}
.qic-app :is(.qic-badge.info,.qic-badge-info){color:#075985;background:#e0f2fe;border:1px solid #bae6fd}
.qic-app :is(.qic-badge.neutral,.qic-badge-neutral){color:#475569;background:#f1f5f9;border:1px solid #cbd5e1}
</style>
<style>
    .qic-evidence-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: min(100%, max(50%, 420px));
        gap: 12px;
        margin: 12px 0;
    }

    .qic-evidence-grid-saved { width: 100%; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 720px) {
        .qic-evidence-grid-saved { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    .qic-evidence-grid:empty { display: none; }
    .qic-evidence-card {
        min-width: 0;
        padding: 10px;
        border: 1px solid #d5e5ea;
        border-radius: 10px;
        background: #fff;
        font-size: 12px;
        overflow-wrap: anywhere;
    }
    .qic-evidence-card strong { display: block; }
    .qic-evidence-card p { margin: 5px 0 0; }
    .qic-evidence-card .qic-photo, .qic-evidence-card iframe {
        display: block;
        width: 100%;
        height: clamp(128px, 15vw, 210px);
        margin-top: 6px;
        object-fit: contain;
        border: 0;
        border-radius: 8px;
        background: #f4f8fa;
    }
    .qic-evidence-card .qic-actions { margin-top: 10px; gap: 6px; }
    @media (max-width: 380px) {
        .qic-evidence-grid { grid-template-columns: minmax(0, 1fr); }
    }
</style>
    <style>
    body.qic-app > .qic-shell {
        position: relative;
        isolation: isolate;
        min-height: 100dvh;
        background: linear-gradient(135deg, #edf6f3, #d9eeea 70%, #cfe7e2);
        background-attachment: fixed;
    }
    body.qic-app > .qic-shell::before,
    body.qic-app > .qic-shell::after {
        content: "";
        position: fixed;
        z-index: -1;
        inset: 0 0 0 var(--qic-sidebar-width);
        pointer-events: none;
        background: url("{{ asset('images/qic-workspace-waves.jpg') }}") center / cover no-repeat;
        filter: grayscale(1) invert(1) brightness(1.12) sepia(.45) hue-rotate(125deg);
        mix-blend-mode: multiply;
        transform: scale(1.08);
        clip-path: inset(4%);
        opacity: .26;
        animation: qic-wave-drift 20s ease-in-out infinite alternate;
    }
    body.qic-app > .qic-shell::after {
        opacity: .12;
        animation-direction: alternate-reverse;
        animation-duration: 28s;
    }
    @keyframes qic-wave-drift {
        from { background-position: 36% 18%; transform: scale(1.08) translateX(-4px); }
        to { background-position: 72% 72%; transform: scale(1.08) translateX(4px); }
    }
    @media (max-width: 760px) {
        body.qic-app > .qic-shell::before,
        body.qic-app > .qic-shell::after { inset-inline-start: 0; }
    }
    @media (prefers-reduced-motion: reduce) {
        body.qic-app > .qic-shell::before,
        body.qic-app > .qic-shell::after { animation: none; }
    }
    .qic-app .qic-shell #workspace .qic-workspace-surface {
        --qic-panel: #fffefa;
        background: linear-gradient(135deg, rgb(232 239 235 / 66%), rgb(242 240 232 / 62%));
        border-color: #d9e2db;
    }
    .qic-app .qic-shell #workspace > .qic-page-heading h1,
    .qic-app .qic-shell #workspace > .qic-page-heading .qic-eyebrow,
    .qic-app .qic-shell #workspace > .qic-demo,
    .qic-app .qic-shell #workspace > .qic-demo strong {
        color: #12384b !important;
        background-image: none !important;
        -webkit-text-fill-color: currentColor !important;
    }
    </style>
    @fluxAppearance
    @include('partials.qic-color-theme')
    @include('layouts.qic-responsive')
    <style>
        html:not(.dark) body.qic-app > .qic-shell {
            background-color: #f3f9ff;
            background-image:
                radial-gradient(#8ed5e748 1px, transparent 1px),
                radial-gradient(ellipse at 77% 24%, #bde9ed35, transparent 50%),
                linear-gradient(140deg, #f5faff, #f0f8fb);
            background-size: 24px 24px, auto, auto;
            background-repeat: repeat, no-repeat, no-repeat;
        }

        html:not(.dark) body.qic-app .qic-workspace-surface {
            background: rgb(245 250 255 / 68%);
            border-color: #dceaf4;
        }
    </style>
<style>
.qic-app .qic-shell #workspace { font-size: 17px; }
.qic-app #workspace :is(.qic-field, .qic-small, th, td, .qic-button) { font-size: 16px; }
.qic-app #workspace .qic-field :is(input, select, textarea) { font-size: 16px; }
</style>
<style>
.qic-app :is(.qic-sidebar, .qic-topbar) .qic-nav-icon {
    width: 24px;
    height: 24px;
    flex-basis: 24px;
}
.qic-app .qic-sidebar :is(.qic-nav-label, .qic-sidebar-group-label) { font-size: 15px; }
.qic-app .qic-sidebar-tooltip { font-size: 14px; }
.qic-app .qic-topbar > div:first-of-type strong { font-size: 18px; }
.qic-app .qic-topbar > div:first-of-type .qic-small { font-size: 14px; }

@media (min-width: 1200px) {
    .qic-app .qic-shell #workspace {
        max-width: 2040px;
        padding-inline: clamp(28px, 3vw, 60px);
    }
    .qic-app #workspace .qic-page-heading h1 { font-size: clamp(30px, 2.35vw, 40px); }
}
</style>
<style>
.qic-app .qic-sidebar .qic-brand { min-height: 54px; }
.qic-app .qic-sidebar .qic-brand-mark {
    width: 34px;
    height: 38px;
    flex: 0 0 34px;
    font-size: 24px;
}
.qic-app .qic-sidebar .qic-brand-name {
    font-size: 20px;
    font-weight: 800;
    line-height: 1.15;
}
.qic-app .qic-sidebar .qic-brand small {
    font-size: 10px;
    letter-spacing: .65px;
    line-height: 1.35;
}
</style>
<style>
.qic-app .qic-topbar > div:first-of-type .qic-small { font-size: clamp(15px, 1.1vw, 18px); }
.qic-app .qic-topbar > div:first-of-type strong { font-size: clamp(20px, 1.5vw, 25px); }
.qic-app .qic-topbar .qic-topbar-account .qic-user { font-size: clamp(13px, 1vw, 16px); }
.qic-app #workspace > .qic-demo {
    flex-wrap: wrap;
    font-size: clamp(14px, 1vw, 16px);
    line-height: 1.55;
}
</style>
</head>
<body class="qic-app">
@php
    $definition = config('qic_ui.'.$qicRole);
    $links = [];
    foreach (config('qic_ui') as $roleKey => $roleDefinition) {
        foreach ($roleDefinition['pages'] as $pageKey => $pageDefinition) {
            $links[$roleKey][$pageKey] = route($roleKey.'.'.$pageKey, str_contains($pageDefinition['path'], '{issue}') ? ['issue' => '__ISSUE__'] : []);
        }
    }
    $boot = [
        'role' => $qicRole, 'page' => $qicPage ?? 'dashboard', 'screen' => $qicScreen ?? 'dashboard',
        'issue' => request()->route('issue'), 'links' => $links,
        'user' => ['id' => (string) auth()->id(), 'name' => auth()->user()->name, 'email' => auth()->user()->email],
        'accountUrl' => route('profile.edit'),
    ];
@endphp
<a href="#workspace" class="qic-skip">Lewati navigasi</a>
<aside id="qic-sidebar" class="qic-sidebar" aria-label="Navigasi {{ $definition['label'] }}">
    <button class="qic-brand qic-sidebar-brand-toggle" type="button" data-qic-sidebar-expand
        aria-controls="qic-role-navigation" aria-expanded="false" aria-label="Tampilkan label menu">
        <span class="qic-brand-mark" aria-hidden="true">Q</span>
        <span class="qic-nav-label">
            <span class="qic-brand-name">QICResolve</span>
            <small>QUALITY ISSUE WORKSPACE</small>
        </span>
    </button>
    <a class="qic-brand qic-sidebar-brand-mobile" href="{{ route($qicRole.'.dashboard') }}" aria-label="QICResolve">
        <span class="qic-brand-mark" aria-hidden="true">Q</span>
        <span class="qic-nav-label">
            <span class="qic-brand-name">QICResolve</span>
            <small>QUALITY ISSUE WORKSPACE</small>
        </span>
    </a>
    <button type="button" class="qic-nav-item qic-sidebar-close" data-qic-sidebar-close>
        @include('layouts.qic-icon', ['icon' => 'close'])
        <span>Tutup menu</span>
    </button>
    <div class="qic-nav-label qic-role-label">
        {{ $definition['label'] }}<small>{{ $definition['subtitle'] }}</small>
    </div>
    @include('layouts.qic-sidebar-navigation')
    <div class="qic-sidebar-end">
        @if (auth()->user()?->role === 'project_owner')
            <a class="qic-nav-item" href="{{ route('dashboard', ['view' => 'workspaces']) }}"
                aria-label="Ganti workspace demo">
                @include('layouts.qic-icon', ['icon' => 'switch'])
                <span class="qic-nav-label">Ganti workspace demo</span>
            </a>
        @endif
        <a class="qic-nav-item" href="{{ route($qicRole.'.profile') }}" aria-label="Profil"
            @if (($qicPage ?? '') === 'profile') aria-current="page" @endif>
            @include('layouts.qic-icon', ['icon' => 'profile'])
            <span class="qic-nav-label">Profil</span>
        </a>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="qic-nav-item" type="submit" aria-label="Keluar akun">
                @include('layouts.qic-icon', ['icon' => 'logout'])
                <span class="qic-nav-label">Keluar akun</span>
            </button>
        </form>
    </div>
</aside>
<div id="qic-sidebar-tooltip" class="qic-sidebar-tooltip" aria-hidden="true" hidden></div>
<div class="qic-shell">
    <header class="qic-topbar"><button type="button" class="qic-button qic-secondary qic-menu" data-menu aria-controls="qic-sidebar" aria-expanded="false" aria-label="Buka menu">@include('layouts.qic-icon', ['icon' => 'menu'])</button><div><span class="qic-muted qic-small">{{ $definition['label'] }}</span>@unless (($qicPage ?? '') === 'sla-monitoring')<strong>{{ $qicTitle ?? 'Workspace' }}</strong>@endunless</div><div class="qic-topbar-account">
        <a class="qic-notification-link" href="{{ route($qicRole.'.notifications') }}"
            aria-label="{{ ($unreadCount ?? 0) > 0 ? 'Notifikasi, '.$unreadCount.' belum dibaca' : 'Notifikasi' }}"
            title="Notifikasi">
            @include('layouts.qic-icon', ['icon' => 'notifications'])
            @if (($unreadCount ?? 0) > 0)
                <span class="qic-unread-count" aria-hidden="true">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
            @endif
        </a>
        <a class="qic-user" href="{{ route($qicRole.'.profile') }}">{{ auth()->user()->name }}</a>
    </div></header>
    <main id="workspace" tabindex="-1">
        <div class="qic-demo"><strong>Database aktif</strong><span>Issue dan evidence tersimpan di server. Metadata impor ditandai sebagai simulasi.</span></div>
        <div class="qic-page-heading"><div><span class="qic-eyebrow">QICRESOLVE / {{ $definition['label'] }}</span><h1>{{ $qicTitle ?? 'Workspace' }}</h1></div><div id="qic-page-actions"></div></div>
        <p id="qic-storage-warning" class="qic-warning" role="status" hidden></p>
        <div id="qic-toast" class="qic-toast" role="status" tabindex="-1" hidden></div>
        @if (($qicPage ?? '') === 'dashboard')
            @yield('workspace')
        @else
            <div class="qic-workspace-surface">
                @yield('workspace')
            </div>
        @endif
    </main>
</div>
<script type="application/json" id="qic-boot">{!! json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script>
    (() => {
        const sidebar = document.getElementById('qic-sidebar');
        const tooltip = document.getElementById('qic-sidebar-tooltip');
        const compactViewport = window.matchMedia('(min-width: 761px)');
        const itemSelector = '.qic-brand[aria-label], .qic-nav-item[aria-label]';

        function hideTooltip() {
            tooltip.hidden = true;
        }

        function showTooltip(event) {
            const item = event.target.closest(itemSelector);
            if (!item || !compactViewport.matches || sidebar.classList.contains('is-expanded')) return;
            if (event.type === 'pointerover' && event.pointerType === 'touch') return;

            item.removeAttribute('title');
            tooltip.textContent = item.getAttribute('aria-label');
            tooltip.style.left = `${sidebar.getBoundingClientRect().right + 8}px`;
            const itemBounds = item.getBoundingClientRect();
            tooltip.style.top = `${itemBounds.top + itemBounds.height / 2}px`;
            tooltip.hidden = false;
        }

        sidebar.addEventListener('pointerover', showTooltip);
        sidebar.addEventListener('pointerleave', hideTooltip);
        sidebar.addEventListener('pointerout', (event) => {
            const item = event.target.closest(itemSelector);
            if (item && !item.contains(event.relatedTarget)) hideTooltip();
        });
        sidebar.addEventListener('focusin', showTooltip);
        sidebar.addEventListener('focusout', hideTooltip);
        sidebar.addEventListener('click', hideTooltip);
        sidebar.addEventListener('scroll', hideTooltip);
        sidebar.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') hideTooltip();
        });
        compactViewport.addEventListener('change', hideTooltip);
        window.addEventListener('resize', hideTooltip);
    })();
</script>
@if (($qicPage ?? '') === 'profile')
    <flux:toast.group>
        <flux:toast />
    </flux:toast.group>
    @livewireScripts
    @fluxScripts
@endif
@include('qic-server.table-pagination')
@include('qic-server.photo-modal-compatible')
</body>
</html>
