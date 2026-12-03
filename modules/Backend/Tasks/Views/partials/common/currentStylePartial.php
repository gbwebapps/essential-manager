<style>
    :root {
        --manager-activities-background: #fff3cd;
        --manager-activities-border: #dcc685;
        --manager-activities-accent: #79520c;
        --manager-activities-text: #595044;
        --manager-studio-background: color-mix(in srgb, #d3e3d5 65%, var(--app-surface));
        --manager-studio-border: #95ad9c;
        --manager-studio-accent: #355345;
        --manager-current-background: var(--manager-activities-background);
        --manager-current-border: var(--manager-activities-border);
        --manager-current-accent: var(--manager-activities-accent);
        --manager-current-text: var(--manager-activities-text);
    }
    [data-task-context="activities"] {
        --manager-current-background: var(--manager-activities-background);
        --manager-current-border: var(--manager-activities-border);
        --manager-current-accent: var(--manager-activities-accent);
        --manager-current-text: var(--manager-activities-text);
    }
    [data-task-context="studio"] {
        --manager-current-background: var(--manager-studio-background);
        --manager-current-border: var(--manager-studio-border);
        --manager-current-accent: var(--manager-studio-accent);
        --manager-current-text: var(--manager-studio-accent);
    }
    [data-task-current="true"][data-task-context] > :is(.task-note-header, .studio-panel-heading) { background: var(--manager-current-background) !important; color: var(--manager-current-text) !important; }
    [data-task-current="true"] :is(.task-related-meta, .studio-task-meta, .task-cover-placeholder) { color: var(--manager-current-text) !important; }
    [data-task-current="true"] .badge:is(.task-notes-count, .record-images-count), .task-current-note-count.badge { color: var(--manager-current-accent); background: color-mix(in srgb, var(--manager-current-background) 65%, white); border: 1px solid var(--manager-current-border); }
    [data-task-current="true"] .task-steps-progress .progress { background: color-mix(in srgb, var(--manager-current-accent) 20%, var(--manager-current-background)); }
    [data-task-current="true"] .task-steps-progress .progress-bar { background: var(--manager-current-accent); }
    .task-current-status, .task-current-links, .task-current-meta { display: inline-flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
    .task-current-status { flex-wrap: nowrap; }
    .task-current-meta { display: flex; gap: .5rem 1rem; margin-block-start: .45rem; font-size: .75rem; }
    .task-current-meta > span, .task-current-meta > time { white-space: nowrap; }
    .task-current-note-count.badge { font-size: .8rem; font-weight: 700; }
    .task-current-links { gap: .75rem; margin-inline-start: auto; font-size: .8rem; }
    .task-current-links a { color: inherit; text-decoration: none; white-space: nowrap; }
    .task-current-links a:hover { text-decoration: underline; }
    .task-current-links a:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
</style>
