@php
    $mainPages = ['dashboard', 'issues.index', 'notifications'];
    $navPages = collect($definition['pages'])->filter(fn ($page, $key) => $page['nav'] && $key !== 'profile');
    $navGroups = [
        'Main' => $navPages->only($mainPages)->sortBy(fn ($page, $key) => array_search($key, $mainPages, true)),
        'Workspace' => $navPages->except($mainPages),
    ];
    $notificationTotal = (int) ($unreadCount ?? 0);
@endphp

<div class="qic-sidebar-tools">
    <button class="qic-nav-item qic-sidebar-search-toggle" type="button" data-qic-page-search-toggle
        aria-label="Cari halaman" aria-controls="qic-page-search">
        <svg class="qic-nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 5 5"/>
        </svg>
    </button>
    <div class="qic-sidebar-search">
        <label class="sr-only" for="qic-page-search">Cari halaman</label>
        <input id="qic-page-search" type="search" placeholder="Cari halaman" autocomplete="off"
            aria-controls="qic-role-navigation">
    </div>
</div>
<nav id="qic-role-navigation" aria-label="Menu {{ $definition['label'] }}">
    @foreach ($navGroups as $group => $pages)
        <div class="qic-sidebar-group" data-qic-nav-group data-group-name="{{ $group }}">
            <div class="qic-nav-label qic-sidebar-group-label" aria-hidden="true">{{ $group }}</div>
            @foreach ($pages as $key => $page)
                @php
                    $active = ($qicPage ?? '') === $key;
                    $count = $key === 'notifications' ? $notificationTotal : 0;
                @endphp
                <a class="qic-nav-item" href="{{ route($qicRole.'.'.$key) }}" data-qic-page-link
                    data-page-title="{{ $page['title'] }}"
                    aria-label="{{ $page['title'] }}{{ $count > 0 ? ', '.$count.' belum dibaca' : '' }}"
                    @if ($active) aria-current="page" @endif>
                    @include('layouts.qic-icon', ['icon' => $page['screen']])
                    <span class="qic-nav-label">{{ $page['title'] }}</span>
                    @if ($count > 0)
                        <span class="qic-sidebar-count" aria-hidden="true">{{ $count > 99 ? '99+' : $count }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    @endforeach
    <p class="qic-sidebar-empty" role="status" data-qic-page-empty hidden>Halaman tidak ditemukan.</p>
</nav>

<style>
    .qic-sidebar .qic-sidebar-tools { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
    .qic-app .qic-sidebar .qic-sidebar-brand-mobile { display: none; }
    @media (max-width: 760px) {
        .qic-app .qic-sidebar .qic-sidebar-brand-toggle { display: none; }
        .qic-app .qic-sidebar .qic-sidebar-brand-mobile { display: flex; }
    }
    .qic-sidebar .qic-sidebar-search-toggle { display: none; }
    .qic-sidebar-search { flex: 1; min-width: 0; }
    .qic-sidebar-search input {
        width: 100%; min-height: 38px; border: 1px solid #527783; border-radius: 10px;
        padding: 7px 9px; background: #102c3c; color: #eef8fa; font-size: 13px; color-scheme: dark;
    }
    .qic-sidebar-search input::placeholder { color: #b7d0d9; opacity: 1; }
    .qic-sidebar-group + .qic-sidebar-group { border-top: 1px solid #355464; padding-top: 8px; margin-top: 8px; }
    .qic-sidebar-group-label { padding: 5px 11px; color: #b7d0d9; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .qic-sidebar-group .qic-nav-item { position: relative; }
    .qic-sidebar-count {
        margin-inline-start: auto; flex-shrink: 0; border-radius: 999px; padding: 1px 5px;
        background: #b91c1c; color: white; font-size: 10px; font-weight: 750;
    }
    .qic-sidebar-empty { padding: 6px 11px; color: #d4e6ef; font-size: 13px; }
    @media (min-width: 761px) {
        .qic-sidebar:not(.is-expanded) .qic-sidebar-tools { flex-direction: column; }
        .qic-sidebar:not(.is-expanded) .qic-sidebar-search { display: none; }
        .qic-sidebar:not(.is-expanded) .qic-sidebar-search-toggle { display: flex; }
        .qic-sidebar:not(.is-expanded) .qic-sidebar-count { position: absolute; top: 2px; inset-inline-end: 1px; }
    }
    @media (min-width: 761px) {
        .qic-sidebar:not(.is-expanded) .qic-sidebar-group + .qic-sidebar-group { border-top-color: #6498a4; }
    }
</style>

<script>
    (() => {
        const input = document.getElementById('qic-page-search');
        const sidebar = input.closest('.qic-sidebar');
        const navigation = document.getElementById('qic-role-navigation');
        const groups = [...navigation.querySelectorAll('[data-qic-nav-group]')];
        const links = [...navigation.querySelectorAll('[data-qic-page-link]')];
        const emptyMessage = navigation.querySelector('[data-qic-page-empty]');
        const expand = sidebar.querySelector('[data-qic-sidebar-expand]');

        const filterPages = () => {
            const query = input.value.trim().toLocaleLowerCase('id');
            for (const group of groups) {
                for (const link of group.querySelectorAll('[data-qic-page-link]')) {
                    const text = `${link.dataset.pageTitle} ${group.dataset.groupName}`.toLocaleLowerCase('id');
                    link.hidden = !text.includes(query);
                }
                group.hidden = !group.querySelector('[data-qic-page-link]:not([hidden])');
            }
            emptyMessage.hidden = groups.some(group => !group.hidden);
        };

        input.addEventListener('input', filterPages);
        input.addEventListener('keydown', event => {
            if (event.key !== 'Enter') return;

            const firstMatch = links.find(link => !link.hidden);
            if (firstMatch) {
                event.preventDefault();
                firstMatch.focus();
            }
        });
        sidebar.querySelector('[data-qic-page-search-toggle]').addEventListener('click', () => {
            if (!sidebar.classList.contains('is-expanded')) expand.click();
            input.focus();
        });
        expand.addEventListener('click', () => {
            if (expand.getAttribute('aria-expanded') === 'true') {
                input.value = '';
                filterPages();
            }
        });
    })();
</script>
