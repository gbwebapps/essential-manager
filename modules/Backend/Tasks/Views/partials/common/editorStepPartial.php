<?php $stepFieldPrefix = $fieldPrefix ?? 'tasks-main'; ?>
<div data-task-step-row>
    <div class="task-step-field-row">
        <?= view(\Modules\Backend\Tasks\Config\Views::STEP_DRAG_HANDLE_PARTIAL, [], ['saveData'=>false]); ?>
        <span class="task-step-number" data-step-number><?= is_int($stepIndex) ? $stepIndex + 1 : ''; ?></span>
        <label class="visually-hidden" for="<?= esc($stepFieldPrefix . '-step-' . $stepIndex, 'attr'); ?>" data-step-label><?= ui_text('backend/tasks.labels.step', [], false); ?></label>
        <input type="hidden" name="steps[<?= esc((string) $stepIndex, 'attr'); ?>][uuid]" value="<?= esc($stepUuid, 'attr'); ?>" data-step-uuid>
        <input <?= ui_binding('backend/tasks.placeholders.step', 'placeholder', [], true); ?> type="text" id="<?= esc($stepFieldPrefix . '-step-' . $stepIndex, 'attr'); ?>" name="steps[<?= esc((string) $stepIndex, 'attr'); ?>][title]" class="form-control form-control-sm" value="<?= esc($stepTitle, 'attr'); ?>" placeholder="<?= esc(lang('backend/tasks.placeholders.step'), 'attr'); ?>" data-step-title>
        <div class="task-step-actions">
            <button type="button" class="btn btn-link task-step-action" data-task-step-remove aria-label="<?= esc(lang('backend/tasks.actions.removeStep'), 'attr'); ?>"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
            <?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_add')): ?>
                <button type="button" class="btn btn-link task-step-action" data-modal-note-add aria-label="<?= esc(lang('backend/tasks.actions.addNote'), 'attr'); ?>" title="<?= esc(lang('backend/tasks.actions.addNote'), 'attr'); ?>"><i class="fa-solid fa-note-sticky" aria-hidden="true"></i></button>
            <?php endif; ?>
        </div>
    </div>
    <div class="error_step_<?= esc((string) $stepIndex, 'attr'); ?>_title app-text-danger fw-bold small pt-1" data-work-field-error="steps.<?= esc((string) $stepIndex, 'attr'); ?>.title" aria-live="polite">&nbsp;</div>

    <?php if ((\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_add') || \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_show'))): ?>
        <?= view(\Modules\Backend\Tasks\Config\Views::MODAL_NOTE_GROUP_PARTIAL, ['noteGroupForStep'=>true, 'currentAdmin'=>$currentAdmin ?? null, 'initialNotes'=>$stepNotes[$stepUuid] ?? []], ['saveData' => false]); ?>
    <?php endif; ?>
</div>
