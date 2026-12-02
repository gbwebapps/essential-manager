<?php
    $isDraftBody = $taskBodyDraft ?? false;
    $showBodyNotes = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_show') || ($isDraftBody && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_add'));
    $canWorkSteps = ! $isDraftBody && ($ownerStepActions ?? false) && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_complete');
    $canSortSteps = ($ownerStepSorting ?? false) && (!$isDraftBody || ($ownerDraftSorting ?? false)) && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, empty($task->uuid)||$task->uuid==='preview'?'tasks_add':'tasks_edit');
    $groups = ['task' => $showBodyNotes ? ($task->notes ?? []) : []];
?>
<div class="owner-task-body">
    <?php if (trim((string) ($task->description ?? '')) !== ''): ?>
        <p class="owner-task-description"><?= esc($task->description); ?></p>
    <?php endif; ?>
    <?php if ($groups['task'] !== []): ?>
        <div class="owner-task-notes" aria-label="<?= esc(lang('backend/tasks.panels.taskNotes'), 'attr'); ?>">
            <?php foreach ($groups['task'] as $noteIndex=>$note): ?>
                <?= view('Modules\Backend\Tasks\Views\partials\common\bodyNotePartial', ['note'=>$note, 'noteKey'=>'task-note-'.$noteIndex], ['saveData'=>false]); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (($task->steps ?? []) !== []): ?>
        <ol <?= $canSortSteps ? 'data-owner-step-sort data-task-uuid="'.esc($task->uuid ?? '','attr').'" data-step-order-version="'.esc(\Modules\Backend\Tasks\Models\TasksModel::stepsOrderVersion($task->steps),'attr').'"' : ''; ?> class="owner-task-steps" aria-label="<?= esc(lang('backend/tasks.labels.steps'), 'attr'); ?>">
            <?php foreach ($task->steps as $position=>$step): $stepCheckboxId='owner-step-'.($step->uuid ?? ''); ?>
                <li data-owner-step-index="<?= $position; ?>" class="owner-task-step" data-owner-step="<?= esc($step->uuid ?? '', 'attr'); ?>">
                    <div class="owner-step-row <?= $canSortSteps?'has-owner-sort':''; ?>">
                        <?php if ($canSortSteps): ?><?= view(\Modules\Backend\Tasks\Config\Views::STEP_DRAG_HANDLE_PARTIAL,['stepDragDisabled'=>count($task->steps)<2],['saveData'=>false]); ?><?php endif; ?>
                        <span class="task-step-number" aria-hidden="true"><?= $position+1; ?></span>
                        <?php if ($canWorkSteps): ?>
                            <form novalidate class="form-check form-switch m-0 p-0" data-owner-step-form>
                                <input type="hidden" name="uuid" value="<?= esc($task->uuid, 'attr'); ?>">
                                <input type="hidden" name="step_uuid" value="<?= esc($step->uuid, 'attr'); ?>">
                                <input type="checkbox" role="switch" id="<?= esc($stepCheckboxId, 'attr'); ?>" class="form-check-input" name="completed" value="1" data-owner-step-completion <?= $step->completed ? 'checked' : ''; ?>>
                            </form>
                            <label for="<?= esc($stepCheckboxId, 'attr'); ?>" class="owner-step-label <?= $step->completed ? 'app-text-muted text-decoration-line-through' : ''; ?>"><?= esc($step->title); ?></label>
                        <?php else: ?>
                            <i class="fa-<?= ($step->completed ?? false) ? 'solid fa-square-check app-text-success' : 'regular fa-square'; ?>" aria-hidden="true"></i>
                            <span class="text-break"><?= esc($step->title); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($showBodyNotes && ($step->notes ?? []) !== []): ?>
                        <div class="owner-step-notes">
                            <?php foreach ($step->notes as $noteIndex=>$note): ?>
                                <?= view('Modules\Backend\Tasks\Views\partials\common\bodyNotePartial', ['note'=>$note, 'noteKey'=>'step-'.$position.'-note-'.$noteIndex], ['saveData'=>false]); ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php else: ?>
        <p class="mb-0 app-text-muted"><?= ui_text('backend/tasks.related.emptyLinkedSteps', [], false); ?></p>
    <?php endif; ?>
</div>
