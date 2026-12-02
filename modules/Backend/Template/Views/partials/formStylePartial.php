<style>
    /* Il tema sovrascrive il fondo Bootstrap anche sui controlli disabled. */
    .form-control:disabled,
    .form-select:disabled,
    .ts-wrapper.disabled .ts-control {
        background-color: var(--bs-secondary-bg) !important;
        color: var(--app-text-muted) !important;
        opacity: 1;
    }
    .manager-panel-body { padding: var(--bs-card-spacer-y, 1rem) var(--bs-card-spacer-x, 1rem); }
    .manager-panel-body > p { margin: 0; }
    [data-manager-description-field] { margin-bottom: 0 !important; }
    [data-manager-description-field] .error_description {
        box-sizing: border-box;
        block-size: calc(1.55em + .25rem);
        line-height: 1.55;
        overflow: auto;
        overflow-wrap: anywhere;
    }
    @media (max-width: 575.98px) {
        [data-manager-description-field] .error_description { block-size: calc(3.1em + .25rem); }
    }
</style>
