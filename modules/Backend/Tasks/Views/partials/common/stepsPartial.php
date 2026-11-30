<section data-task-steps-panel data-task-uuid="<?= esc($task->uuid, 'attr'); ?>" data-reload-error="<?= esc(lang('backend/tasks.related.reloadError'), 'attr'); ?>">
<?php $workable = $task->deleted_at === null && $task->owner_deleted_at === null && $task->archived_at === null; $canChangeSteps = $workable && ($action ?? '') === 'show' && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_edit'); $stepsVersion = \Modules\Backend\Tasks\Models\TasksModel::stepsOrderVersion($task->steps); ?>
<div class="card-header rounded-0 d-flex justify-content-between align-items-center" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
    <h2 class="card-title text-start mb-0"><?= ui_text('backend/tasks.panels.steps', [], false); ?></h2>
    <div class="d-flex flex-wrap justify-content-end gap-1">
    <?php if ($workable && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_edit')): ?>
        <button type="button" class="btn btn-sm app-btn-secondary" data-bs-toggle="modal" data-bs-target="#tasks-step-modal" data-task-uuid="<?= esc($task->uuid,'attr'); ?>" data-task-title="<?= esc($task->title,'attr'); ?>"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.addStep', [], false); ?></button>
    <?php endif; ?>
    <button type="button" class="btn btn-sm app-btn-secondary" data-task-steps-reload data-context="show"><i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.buttons.reload', [], false); ?></button>
    </div>
</div>
<div class="card-body">
    <?php if ($task->steps === []): ?><p class="small app-text-muted mb-0"><?= ui_text('backend/tasks.related.emptyLinkedSteps', [], false); ?></p><?php else: ?>
    <ul class="list-unstyled" data-task-work-steps <?= $canChangeSteps ? 'data-task-step-sort' : ''; ?> data-task-uuid="<?= esc($task->uuid, 'attr'); ?>" data-step-order-version="<?= esc($stepsVersion, 'attr'); ?>" data-sort-error="<?= esc(lang('backend/tasks.messages.saveError'), 'attr'); ?>">
        <?php foreach ($task->steps as $stepIndex => $step): $checkboxId = 'complete-step-' . $step->uuid; ?>
            <li data-work-step="<?= esc($step->uuid, 'attr'); ?>">
                <div class="task-step-work-row <?= $canChangeSteps ? 'has-step-drag' : ''; ?>">
                    <?php if ($canChangeSteps): ?><?= view(\Modules\Backend\Tasks\Config\Views::STEP_DRAG_HANDLE_PARTIAL, ['stepDragDisabled'=>count($task->steps)<2], ['saveData'=>false]); ?><?php endif; ?>
                    <span class="task-step-number" aria-hidden="true"><?= $stepIndex + 1; ?></span>
                    <form novalidate class="task-action form-check form-switch m-0 p-0 flex-shrink-0" data-endpoint="<?= $step->completed ? 'reopenStep' : 'completeStep'; ?>">
                        <input type="hidden" name="uuid" value="<?= esc($task->uuid, 'attr'); ?>">
                        <input type="hidden" name="step_uuid" value="<?= esc($step->uuid, 'attr'); ?>">
                        <input id="<?= esc($checkboxId, 'attr'); ?>" type="checkbox" role="switch" name="completed" value="1" class="form-check-input m-0" style="cursor: pointer;" data-step-completion <?= $step->completed ? 'checked' : ''; ?> <?= ! $workable || ! \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_complete') ? 'disabled' : ''; ?> aria-label="<?= esc($step->title, 'attr'); ?>">
                    </form>
                    <label for="<?= esc($checkboxId, 'attr'); ?>" style="cursor: pointer;" class="flex-grow-1 text-break <?= $step->completed ? 'app-text-muted text-decoration-line-through' : ''; ?>"><?= esc($step->title); ?></label>
                    <div class="task-step-actions">
                    <?php if ($workable && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'notes_add')): ?>
                        <button type="button" class="btn btn-link task-step-action" aria-label="<?= esc(lang('backend/tasks.actions.addNote'), 'attr'); ?>" data-bs-toggle="modal" data-bs-target="#tasks-note-modal" data-task-uuid="<?= esc($task->uuid, 'attr'); ?>" data-task-step-title="<?= esc($step->title, 'attr'); ?>" data-task-note-step="<?= esc($step->uuid, 'attr'); ?>" data-task-title="<?= esc($task->title, 'attr'); ?>"><i class="fa-solid fa-note-sticky" aria-hidden="true"></i></button>
                    <?php endif; ?>
                    <?php if ($canChangeSteps): ?>
                        <button type="button" class="btn btn-link task-step-action" data-bs-toggle="modal" data-bs-target="#tasks-step-modal" data-task-uuid="<?= esc($task->uuid,'attr'); ?>" data-task-title="<?= esc($task->title,'attr'); ?>" data-task-step-record="<?= esc(json_encode(['uuid'=>$step->uuid,'title'=>$step->title,'version'=>\Modules\Backend\Tasks\Models\TasksModel::stepContentVersion($step)],JSON_THROW_ON_ERROR),'attr'); ?>" aria-label="<?= esc(lang('backend/tasks.actions.editStep'),'attr'); ?>" title="<?= esc(lang('backend/tasks.actions.editStep'),'attr'); ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                        <form novalidate class="task-action m-0" data-endpoint="deleteStep" data-confirm="<?= esc(lang('backend/tasks.messages.confirmDeleteStep'), 'attr'); ?>">
                            <input type="hidden" name="uuid" value="<?= esc($task->uuid, 'attr'); ?>">
                            <input type="hidden" name="step_uuid" value="<?= esc($step->uuid, 'attr'); ?>">
                            <input type="hidden" name="version" value="<?= esc($stepsVersion, 'attr'); ?>">
                            <button type="submit" class="btn btn-link task-step-action app-text-danger" aria-label="<?= esc(lang('backend/tasks.actions.removeStep'), 'attr'); ?>" title="<?= esc(lang('backend/tasks.actions.removeStep'), 'attr'); ?>"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                        </form>
                    <?php endif; ?>
                    </div>
                </div>
                <?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'notes_show')): ?>
                    <div class="task-related-panel" data-step-note-items="<?= esc($step->uuid, 'attr'); ?>">
                        <?= view(\Modules\Backend\Tasks\Config\Views::NOTES_PARTIAL, ['task' => $task, 'currentAdmin' => $currentAdmin, 'taskNotes' => $stepNotes[$step->uuid] ?? [], 'notesForStep' => true], ['saveData' => false]); ?>
                    </div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>

</section>
