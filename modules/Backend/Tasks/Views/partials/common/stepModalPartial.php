<?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_edit') && (empty($task) || ($task->deleted_at === null && $task->archived_at === null && $task->owner_deleted_at === null))): ?>
<?= view(\Modules\Backend\Template\Config\Views::MODAL_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
<div class="modal fade transfer-modal manager-work-modal" id="tasks-step-modal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="tasks-step-title" aria-hidden="true" data-save-error="<?= esc(lang('backend/tasks.messages.saveError'),'attr'); ?>" data-add-title="<?= esc(lang('backend/tasks.actions.addStep'),'attr'); ?>" data-edit-title="<?= esc(lang('backend/tasks.actions.editStep'),'attr'); ?>" data-task-uuid="<?= esc($task->uuid ?? '', 'attr'); ?>" data-task-title="<?= esc($task->title ?? '', 'attr'); ?>">
    <div class="modal-dialog modal-dialog-centered transfer-export-dialog"><div class="modal-content shadow">
        <form novalidate method="post" id="tasks-step-form">
            <div class="modal-header"><div>
                <h2 class="modal-title" id="tasks-step-title"><?= ui_text('backend/tasks.actions.addStep', [], false); ?></h2>
                <p class="transfer-intro mb-0" data-step-feedback role="status" data-default-feedback="<?= esc(lang('backend/tasks.related.stepSaveNotice'),'attr'); ?>"><?= ui_text('backend/tasks.related.stepSaveNotice', [], false); ?></p>
            </div><button type="button" class="btn btn-sm app-btn-danger transfer-modal-close" data-bs-dismiss="modal"><i class="fa-solid fa-xmark me-2" aria-hidden="true"></i><?= ui_text('backend/tasks.buttons.close', [], false); ?></button></div>
            <div class="modal-body">
                <input type="hidden" name="uuid" value="<?= esc($task->uuid ?? '', 'attr'); ?>">
                <input type="hidden" name="step_uuid" value="">
                <input type="hidden" name="version" value="">
                <div class="mb-3"><label for="tasks-step-task" class="form-label"><?= ui_text('backend/tasks.labels.title', [], false); ?></label><input type="text" class="form-control" id="tasks-step-task" disabled value="<?= esc($task->title ?? '', 'attr'); ?>"></div>
                <label for="tasks-step-text" class="form-label required-field"><?= ui_text('backend/tasks.labels.step', [], false); ?></label>
                <input type="text" class="form-control" name="title" id="tasks-step-text" placeholder="<?= esc(lang('backend/tasks.placeholders.step'),'attr'); ?>" aria-required="true">
                <div class="app-text-danger fw-bold small" data-work-field-error="title" aria-live="polite"></div>
                <div class="app-text-danger fw-bold small" data-work-form-errors role="status"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm app-btn-secondary" data-modal-reset><i class="fa-solid fa-arrow-rotate-left me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.buttons.resetData', [], false); ?></button><button type="submit" class="btn btn-sm app-btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.buttons.sendData', [], false); ?></button></div>
        </form>
    </div></div>
</div>
<?php endif; ?>
