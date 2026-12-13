<style>
    .qic-app #workspace { container: qic-content / inline-size; }
    .qic-app #workspace :is(.qic-table-scroll, .qic-table-wrap) {
        min-width: 0;
        max-width: 100%;
        overflow-x: auto;
    }
    .qic-app #workspace .qic-menu-grid > .qic-card { min-width: 0; }
    .qic-app .qic-topbar > div:not(.qic-topbar-account) { min-width: 0; overflow-wrap: anywhere; }

    /* The dashboard reacts to available content width after the sidebar is opened. */
    @container qic-content (max-width: 960px) {
        .qic-app #workspace .qic-dashboard-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .qic-app #workspace .qic-dashboard-grid > :nth-child(n+3) { grid-column: 1 / -1; }
        .qic-app #workspace .qic-issue-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @container qic-content (max-width: 630px) {
        .qic-app #workspace :is(.qic-dashboard-grid, .qic-profile-grid, .qic-workspace-settings-grid, .qic-sla-visuals) {
            grid-template-columns: minmax(0, 1fr);
        }
        .qic-app #workspace .qic-progress-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .qic-app #workspace .qic-detail-tabs > a { flex: 1 1 135px; }
    }
    @container qic-content (max-width: 440px) {
        .qic-app #workspace :is(.qic-form-grid, .qic-upload-grid, .qic-filters, .qic-profile-fields) {
            grid-template-columns: minmax(0, 1fr);
        }
        .qic-app #workspace .qic-menu-grid > .qic-card > table {
            min-width: 0;
            table-layout: fixed;
            overflow-wrap: anywhere;
        }
    }

    /* Keep the content at its usual width when the rail opens on a tablet. */
    @media (min-width: 761px) and (max-width: 1100px) {
        .qic-app:has(.qic-sidebar.is-expanded) .qic-shell { margin-inline-start: 64px; }
        .qic-app #workspace { padding-inline: 22px; }
        .qic-app .qic-topbar { padding-inline: 22px; }
    }

    @media (max-width: 760px) {
        .qic-app .qic-topbar { padding: 10px 12px; gap: 8px; min-height: 64px; }
        .qic-app .qic-topbar .qic-menu { display: inline-grid; place-items: center; min-width: 44px; }
        .qic-app .qic-topbar .qic-topbar-account { gap: 6px; min-width: 0; }
        .qic-app .qic-topbar .qic-user {
            max-width: min(24vw, 120px); padding-inline: 8px;
            overflow: hidden; white-space: nowrap; text-overflow: ellipsis;
        }
        .qic-app #workspace { padding: 14px 12px 30px; }
        .qic-app .qic-sidebar { overscroll-behavior-y: contain; }
        .qic-app #workspace :is(input, select, textarea):not([type="checkbox"], [type="radio"]) { font-size: 16px; }
        .qic-app dialog.qic-modal { max-width: calc(100vw - 20px); max-height: calc(100dvh - 20px); overflow: auto; }
        .qic-app .qic-report-modal iframe { height: 65dvh; }
    }
</style>
