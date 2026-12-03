<?= view(\Modules\Backend\Template\Config\Views::OWNER_LIST_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::SECTION_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<style>
    #applications-list .application-count.badge {
        color: var(--app-text);
        background: #ffffff;
        border: 1px solid color-mix(in srgb, var(--app-text) 35%, transparent);
        font-size: .8rem;
        font-weight: 700;
        padding: .3em .55em;
    }
    #applications-list .application-count[data-count-kind="tasks"] { color: #79520c; background: #fff0c2; }
    #applications-list .application-count[data-count-kind="notes"] { color: #146c43; background: #dceee3; border-color: #a3cfbb; }
    :is(#edit-applications-container, #show-applications-container) .card-header { min-block-size: 3.25rem; padding-block: .625rem; }
    .application-related-panel .task-related-item { border: 1px solid color-mix(in srgb, var(--app-border) 30%, transparent); border-radius: .25rem; }
    .application-related-panel .task-related-item + .task-related-item { margin-block-start: .5rem; }
    .application-task-detail { --bs-card-spacer-x: 1rem; --bs-card-spacer-y: 1rem; --bs-card-border-width: 1px; --bs-card-border-color: var(--app-border); font-size: 1rem; }
    .application-task-detail .card-body { padding: 1rem; }
    .application-task-detail .card-header { border-top: 1px solid var(--app-border) !important; border-bottom: 1px solid var(--app-border); padding: .625rem 1rem; min-block-size: 3.25rem; }
    .application-task-detail .owner-task-steps { margin: 0; }
    .application-task-row-header { display: block !important; padding: .8rem 1rem; }
    .application-task-summary { display: flex; align-items: flex-start; gap: .85rem; min-width: 0; }
    .application-task-summary .application-related-summary { flex: 1; min-width: 0; }
    .application-task-summary .application-related-title { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; white-space: normal; overflow-wrap: anywhere; }
    .application-task-summary .task-related-meta { margin-top: .5rem; }
    .application-task-row-actions { margin-top: .65rem; padding-top: .5rem; border-top: 1px solid color-mix(in srgb, var(--app-border) 30%, transparent); }
    #applications-task-detail-modal .modal-body { padding: 0; }
    #applications-task-detail-modal .application-task-detail .card-header { border-inline: 0; }
</style>

<?= view(\Modules\Backend\Tasks\Config\Views::BODY_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
