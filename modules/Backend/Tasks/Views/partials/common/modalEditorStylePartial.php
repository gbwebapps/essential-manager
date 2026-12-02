<style>
    .manager-work-modal.task-modal-complete .modal-dialog { margin-block: 1rem !important; min-block-size: calc(100% - 2rem); }
    .manager-work-modal.task-modal-complete .modal-content { block-size: auto; }
    .manager-work-modal.task-modal-complete .modal-content > form { block-size: auto; }
    .manager-work-modal.task-modal-complete .modal-body { flex: 0 1 auto; padding: 0; }
    .manager-work-modal.task-modal-complete .modal-header { border-bottom: 0; }
    .manager-work-modal.task-modal-complete .modal-footer { border-top: 0; }
    .manager-work-modal.task-modal-complete .modal-footer [data-work-form-errors] { flex: 1; min-inline-size: 0; margin-inline-end: auto; }
    .task-modal-sections {
        --bs-card-border-width: var(--bs-border-width, 1px);
        --bs-card-border-color: var(--app-border);
        --bs-card-spacer-x: 1rem;
        --bs-card-spacer-y: 1rem;
    }
    .task-modal-sections .card-body { padding: var(--bs-card-spacer-y) var(--bs-card-spacer-x); }
    .task-modal-sections [data-task-steps] > .card-body { display: grid; }
    .task-modal-sections [data-task-step-list] { grid-column: 1; grid-row: 1; }
    .task-modal-sections [data-editor-empty="steps"],
    .task-modal-sections [data-work-field-error="steps"] { grid-column: 1; grid-row: 2; }
    .task-modal-sections [data-work-field-error="steps"] { block-size: 1.55em; padding-block-start: 0; }
    .task-modal-sections [data-task-steps]:has([data-work-field-error="steps"]:not(:empty)) [data-editor-empty="steps"] { visibility: hidden; }
    .manager-work-modal [data-modal-status-choice] .ts-dropdown { top: auto !important; bottom: 100%; margin: 0 0 .25rem; }
    .task-modal-sections > .card-header,
    .task-modal-sections > .task-editor-section > .card-header {
        min-block-size: 3.25rem;
        padding: .625rem 1rem;
    }
    /* Il tema azzera border-top con !important: ripristina ogni testata del form. */
    .task-modal-sections .card-header { border-top: 1px solid var(--app-border) !important; }
    .task-modal-sections > .task-editor-section > .card-header [data-task-editor-actions] { margin-top: 0 !important; justify-content: flex-end; }
    .task-modal-sections > .task-editor-section > .card-header button { white-space: nowrap; }
    .task-modal-note-group { margin: 0; }
    .task-modal-note { margin-block-start: 0; padding: 0; border: 1px solid color-mix(in srgb, var(--app-border) 30%, transparent); border-radius: .25rem; }
    .task-modal-note + .task-modal-note { margin-block-start: .5rem; }
    .task-modal-note > .task-note-header { display: flex; align-items: center; justify-content: space-between; gap: .5rem; min-block-size: 1.8rem; padding: 0; cursor: pointer; overflow-wrap: anywhere; }
    .task-modal-note-title { border: 0; background: transparent; padding: .5rem .75rem; display: flex; align-items: center; min-inline-size: 0; flex: 1; }
    .task-modal-note > .task-note-header:hover { background: color-mix(in srgb, var(--app-surface-inverse) 10%, var(--app-surface-muted)); }
    .task-modal-note-actions { padding-inline-end: .5rem; display: flex; gap: .35rem; align-items: center; justify-content: flex-end; flex-wrap: wrap; flex-shrink: 0; max-inline-size: 100%; white-space: nowrap; }
    .task-modal-note .btn-link { color: var(--app-text); text-decoration: none; box-shadow: none !important; }
    .task-modal-note [data-work-field-error] {
        box-sizing: border-box;
        block-size: calc(1.55em + .25rem);
        padding-block-start: .25rem;
        line-height: 1.55;
        overflow: auto;
        overflow-wrap: anywhere;
        scrollbar-width: thin;
        overscroll-behavior: contain;
    }
    @media (max-width: 575.98px) {
        .manager-work-modal.task-modal-complete .modal-footer { flex-wrap: wrap; padding: .75rem; }
        .manager-work-modal.task-modal-complete .modal-footer [data-work-form-errors] { flex-basis: 100%; }

        .task-modal-note [data-work-field-error] { block-size: calc(3.1em + .25rem); }
        .task-modal-note > .task-note-header { flex-wrap: wrap; }
        .task-modal-note-title { flex-basis: 100%; }
        .task-modal-note-actions { margin-inline-start: auto; }
    }
    [data-checklist-picker] .ts-control { flex-wrap: nowrap; }
    [data-checklist-picker] .ts-control > .item { min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .task-editor-field > legend { margin-bottom: .5rem; }
    .task-editor-field > [data-task-editor-actions], .task-editor-field [data-task-editor-actions] { margin-top: .25rem !important; }
    .task-editor-field .task-note-editor, .task-editor-field .task-editor-notes-panel { display: contents; }
    .task-editor-field [data-related-items] > p { display: none; }
</style>
