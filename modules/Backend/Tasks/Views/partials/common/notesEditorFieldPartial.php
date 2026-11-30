<?php
    $canAddEditorNotes = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_add');
    $canReadEditorNotes = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_show');
    $editorNoteActions = ['currentAdmin'=>$currentAdmin ?? null, 'showAddStepAction'=>false, 'showAddNoteAction'=>true, 'showNoteReload'=>! empty($task->uuid) && $canReadEditorNotes];
?>
<?php if ($canAddEditorNotes || $canReadEditorNotes): ?>
<fieldset class="<?= ! empty($sectionPanel)?'m-0 task-editor-section':'mb-2'; ?> task-editor-field" data-task-note-fieldset data-task-uuid="<?= esc($task->uuid ?? '', 'attr'); ?>" data-reload-error="<?= esc(lang('backend/tasks.related.reloadError'), 'attr'); ?>" <?= ! empty($sectionPanel)?'data-task-editor-section aria-labelledby="tasks-notes-heading"':''; ?>>
    <?php if (empty($sectionPanel)): ?>
    <legend class="form-label fs-6 float-none"><i class="fa-solid fa-note-sticky fa-fw me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.related.notes', [], false); ?></legend>
    <?php else: ?>
    <div class="card-header rounded-0 d-flex justify-content-between align-items-center gap-2" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
        <h2 class="card-title mb-0" id="tasks-notes-heading"><?= ui_text('backend/tasks.related.notes', [], false); ?></h2>
        <?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_ACTIONS_PARTIAL, $editorNoteActions, ['saveData'=>false]); ?>
    </div><div class="card-body">
    <?php endif; ?>
    <div id="task-note-items">
        <?= view(\Modules\Backend\Tasks\Config\Views::MODAL_NOTES_PARTIAL, ['currentAdmin'=>$currentAdmin ?? null, 'includeTaskNotes'=>true, 'taskNotes'=>$taskNotes ?? []], ['saveData'=>false]); ?>
    </div>
    <?php if (empty($sectionPanel)): ?>
        <?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_ACTIONS_PARTIAL, $editorNoteActions, ['saveData'=>false]); ?>
    <?php else: ?>
    <p class="small mb-0" data-editor-empty="notes" <?= ! empty($taskNotes)?'hidden':''; ?>><?= ui_text('backend/tasks.related.emptyNotesDraft', [], false); ?></p>
    </div>
    <?php endif; ?>
</fieldset>
<?php endif; ?>
