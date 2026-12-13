<style>
    :root.dark {
        color-scheme: dark;
        --qic-dark-bg: #101e29;
        --qic-dark-panel: #172b37;
        --qic-dark-raised: #203a46;
        --qic-dark-border: #426373;
        --qic-dark-text: #eef8fa;
        --qic-dark-muted: #b9d1d9;
        --qic-dark-link: #91e3e1;
    }

    .dark .qic-app {
        --q-bg: var(--qic-dark-bg);
        --q-ink: var(--qic-dark-text);
        --q-muted: var(--qic-dark-muted);
        --q-line: var(--qic-dark-border);
        --q-primary: var(--qic-dark-link);
        color-scheme: dark;
    }

    .dark .qic-app .qic-shell {
        background-color: var(--qic-dark-bg);
        background-image: linear-gradient(135deg, #101e29, #12343b);
    }

    .dark .qic-app .qic-workspace-surface {
        --qic-panel: var(--qic-dark-panel);
        background: rgb(19 42 50 / 84%);
        border-color: var(--qic-dark-border);
    }

    .dark .qic-app #workspace :is(.qic-card, dialog, .qic-modal, .qic-toast),
    .dark .qic-app .qic-modal {
        background: var(--qic-dark-panel);
        color: var(--qic-dark-text);
        border-color: var(--qic-dark-border);
        box-shadow: none;
    }

    .dark .qic-app #workspace :is(
        .qic-empty, .qic-upload, .qic-file-row, .qic-review-note, .qic-details,
        .qic-summary-facts > *, .qic-sla-donut-center, .qic-detail-tabs, .qic-progress-steps,
        .qic-attachments figure, .qic-profile-fields > div, .qic-complaint-ring > div, th
    ) {
        background: var(--qic-dark-raised);
        color: var(--qic-dark-text);
        border-color: var(--qic-dark-border);
    }

    .dark .qic-app #workspace :is(input, select, textarea):not([type="checkbox"], [type="radio"], [type="range"]),
    .dark .qic-app #workspace .qic-secondary {
        background: var(--qic-dark-panel);
        color: var(--qic-dark-text) !important;
        border-color: var(--qic-dark-border);
    }

    .dark .qic-app #workspace .qic-secondary:hover {
        background: var(--qic-dark-raised);
        border-color: var(--qic-dark-link);
    }

    .dark .qic-app #workspace :is(td, .qic-demo, .qic-timeline, .qic-detail-tabs) {
        border-color: var(--qic-dark-border);
    }

    .dark .qic-app #workspace :is(.qic-demo, .qic-footer, .qic-details dt, .qic-profile-fields dt, label, small, .qic-bar-label),
    .dark .qic-app #workspace ::placeholder {
        color: var(--qic-dark-muted);
        opacity: 1;
    }

    .dark .qic-app #workspace :is(h1, h2, h3, h4, a:not(.qic-button, .qic-badge), .qic-link-button, .qic-demo strong) {
        color: var(--qic-dark-link) !important;
        background-image: none !important;
        -webkit-text-fill-color: currentColor !important;
    }

    .dark .qic-app #workspace :is(.qic-warning, .qic-error, .qic-success) {
        background: var(--qic-dark-raised);
        color: var(--qic-dark-text);
    }

    .dark .qic-app #workspace :is(.qic-summary-head, .qic-line-panel) :is(h2, h3, h4) {
        color: white !important;
    }

    @media screen {
        .dark .qic-closure-report {
            background: var(--qic-dark-bg);
            color: var(--qic-dark-text);
        }

        .dark .qic-closure-report :is(header, section, dialog, nav a, nav button, .report-attachment, th) {
            background: var(--qic-dark-panel);
            color: var(--qic-dark-text);
            border-color: var(--qic-dark-border);
        }

        .dark .qic-closure-report :is(td, .report-brand) {
            border-color: var(--qic-dark-border);
        }

        .dark .qic-closure-report :is(a, .report-brand, .report-attachment strong) {
            color: var(--qic-dark-link);
        }
    }
</style>
