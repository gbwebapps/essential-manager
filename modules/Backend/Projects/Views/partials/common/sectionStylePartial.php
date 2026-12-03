<?= view(\Modules\Backend\Template\Config\Views::OWNER_LIST_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::SECTION_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<style>
    #projects-list .project-count.badge {
        color: var(--app-text);
        background: #ffffff;
        border: 1px solid color-mix(in srgb, var(--app-text) 35%, transparent);
        font-size: .8rem;
        font-weight: 700;
        padding: .3em .55em;
    }
    #projects-list .project-count[data-count-kind="tasks"] { color: #79520c; background: #fff0c2; }
    #projects-list .project-count[data-count-kind="notes"] { color: #146c43; background: #dceee3; border-color: #a3cfbb; }
    :is(#edit-projects-container, #show-projects-container) .card-header { min-block-size: 3.25rem; padding-block: .625rem; }
    .project-related-panel .task-related-item { border: 1px solid color-mix(in srgb, var(--app-border) 30%, transparent); border-radius: .25rem; }
    .project-related-panel .task-related-item + .task-related-item { margin-block-start: .5rem; }
    .project-task-detail { --bs-card-spacer-x: 1rem; --bs-card-spacer-y: 1rem; --bs-card-border-width: 1px; --bs-card-border-color: var(--app-border); font-size: 1rem; }
    .project-task-detail .card-body { padding: 1rem; }
    .project-task-detail .card-header { border-top: 1px solid var(--app-border) !important; border-bottom: 1px solid var(--app-border); padding: .625rem 1rem; min-block-size: 3.25rem; }
    .project-task-detail .owner-task-steps { margin: 0; }
    .project-task-row-header { display: block !important; padding: .8rem 1rem; }
    .project-task-summary { display: flex; align-items: flex-start; gap: .85rem; min-width: 0; }
    .project-task-summary .project-related-summary { flex: 1; min-width: 0; }
    .project-task-summary .project-related-title { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; white-space: normal; overflow-wrap: anywhere; }
    .project-task-summary .task-related-meta { margin-top: .5rem; }
    .project-task-row-actions { margin-top: .65rem; padding-top: .5rem; border-top: 1px solid color-mix(in srgb, var(--app-border) 30%, transparent); }
    #projects-task-detail-modal .modal-body { padding: 0; }
    #projects-task-detail-modal .project-task-detail .card-header { border-inline: 0; }
</style>

<?= view(\Modules\Backend\Tasks\Config\Views::BODY_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
