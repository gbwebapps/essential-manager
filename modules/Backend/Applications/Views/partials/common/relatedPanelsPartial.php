<?= view(\Modules\Backend\Tasks\Config\Views::ACTION_LINKS_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?php if (($draftMode ?? false) === true): ?>
    <?= view(\Modules\Backend\Applications\Config\Views::SECTION_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?php endif; ?>
<?php
    $applicationEditDraft = ($action ?? '') === 'edit';
    $isDraft = ($draftMode ?? false) === true || $applicationEditDraft;
    $hasApplication = ! empty($application->uuid);
    $relatedReadOnly = $hasApplication && (($application->deleted_at ?? null) !== null || ($application->project_deleted_at ?? null) !== null);
    $relatedPanels = [
        'task' => ['permission' => 'tasks_show', 'addPermission' => 'tasks_add', 'items' => $applicationTasks ?? []],
        'note' => ['permission' => 'notes_show', 'addPermission' => 'notes_add', 'items' => $applicationNotes ?? []],
    ];
?>
<style>
    .application-related-panel .card-header { gap: .5rem; flex-wrap: wrap; border-top: 1px solid var(--app-border) !important; }
    .application-related-panel .collapsing { transition: height .3s ease-in-out; }
    @media (prefers-reduced-motion: reduce) {
        [data-application-draft-root] .application-related-toggle > .fa-chevron-right, .application-related-panel .collapsing { transition: none; }
    }
</style>
<?php foreach ($relatedPanels as $relatedKind => $relatedPanel): ?>
    <?php if ( ! \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, $relatedPanel['permission'])): continue; endif; ?>
    <section class="application-related-panel task-related-panel" data-application-related-panel="<?= $relatedKind; ?>" <?= $isDraft ? 'data-application-draft-panel' : ''; ?> data-current-task-uuid="<?= esc($currentTaskUuid ?? '','attr'); ?>" data-related-context="<?= ($action ?? '') === 'show' ? 'show' : 'edit'; ?>" data-read-only="<?= $relatedReadOnly ? 'true' : 'false'; ?>" data-application-uuid="<?= esc($application->uuid ?? '', 'attr'); ?>" data-application-name="<?= esc($application->name ?? '', 'attr'); ?>" data-reload-error="<?= esc(lang('backend/applications.related.reloadError'), 'attr'); ?>">
        <div class="card-header rounded-0 d-flex justify-content-between align-items-center">
            <h2 class="card-title text-start mb-0"><?= ui_text('backend/applications.related.' . $relatedKind . 's', [], false); ?></h2>
            <div class="d-flex flex-wrap gap-1">
                <?php if (($hasApplication || $isDraft) && ! $relatedReadOnly && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, $relatedPanel['addPermission'])): ?>
                    <button type="button" class="btn btn-sm app-btn-secondary" data-bs-toggle="modal" data-bs-target="#applications-add-<?= $relatedKind; ?>-modal">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= ui_text('backend/applications.actions.' . ($relatedKind === 'task' ? 'addTask' : 'addNote'), [], false); ?>
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-sm app-btn-secondary" data-related-reload aria-controls="application-<?= $relatedKind; ?>-items">
                    <i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i><?= ui_text('backend/applications.buttons.reload', [], false); ?>
                </button>
            </div>
        </div>
        <div class="<?= $isDraft ? 'error_' . ($relatedKind === 'task' ? 'tasks' : 'notes') . ' ' : ''; ?>app-text-danger fw-bold small px-3" data-draft-errors="<?= $relatedKind; ?>" role="status" hidden></div>
        <div id="application-<?= $relatedKind; ?>-items" class="manager-panel-body" data-related-items>
            <?php if ($isDraft && ! $applicationEditDraft): ?>
                <p class="small app-text-muted mb-0"><?= ui_text('backend/applications.draft.' . ($relatedKind === 'task' ? 'noTasks' : 'noNotes'), [], false); ?></p>
            <?php else: ?>
            <?= view(\Modules\Backend\Applications\Config\Views::RELATED_ITEMS_PARTIAL, ['currentTaskUuid'=>$currentTaskUuid ?? null, 'relatedKind' => $relatedKind, 'relatedDraft'=>$applicationEditDraft, 'applicationEditDraft'=>$applicationEditDraft, 'draftSeed'=>$applicationEditDraft, 'relatedReadOnly' => $relatedReadOnly, 'relatedItems' => $relatedPanel['items'], 'relatedApplication' => $application ?? null, 'currentAdmin' => $currentAdmin ?? null], ['saveData' => false]); ?>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
