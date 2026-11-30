            <fieldset class="m-0 task-editor-field task-editor-section" data-task-steps-editor data-task-uuid="<?= esc($task->uuid ?? '','attr'); ?>" data-reload-error="<?= esc(lang('backend/tasks.related.reloadError'),'attr'); ?>" data-step-reload-confirm="<?= esc(lang('backend/tasks.related.confirmReloadSteps'),'attr'); ?>" data-task-editor-section aria-labelledby="tasks-steps-heading" data-task-steps data-optional-steps="true" data-standalone="true" data-field-prefix="tasks-main" data-step-label="<?= esc(lang('backend/tasks.labels.step'), 'attr'); ?>">
                <div class="card-header rounded-0 d-flex justify-content-between align-items-center gap-2" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);"><h2 class="card-title mb-0" id="tasks-steps-heading"><?= ui_text('backend/tasks.labels.steps', [], false); ?></h2><?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_ACTIONS_PARTIAL, ['currentAdmin' => $currentAdmin, 'task' => $task ?? null, 'showAddStepAction'=>true, 'showAddNoteAction'=>false, 'showStepReload'=>$editing], ['saveData' => false]); ?></div><div class="card-body">
                <div data-task-step-list>
                    <?php foreach ($task->steps ?? [] as $stepIndex => $taskStep): ?>
                        <?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_STEP_PARTIAL, ['fieldPrefix' => 'tasks-main', 'stepIndex' => $stepIndex, 'stepTitle' => $taskStep->title, 'stepUuid' => $taskStep->uuid ?? '', 'task' => $task ?? null, 'stepNotes' => $stepNotes ?? [], 'currentAdmin' => $currentAdmin], ['saveData' => false]); ?>
                    <?php endforeach; ?>
                </div>

                <p class="small mb-0" data-editor-empty="steps" <?= ! empty($task->steps)?'hidden':''; ?>><?= ui_text($editing ? 'backend/tasks.related.emptyLinkedSteps' : 'backend/tasks.related.emptyStepsDraft', [], false); ?></p>
                <template data-task-step-template><?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_STEP_PARTIAL, ['fieldPrefix' => 'tasks-main', 'stepIndex' => '__new__', 'stepTitle' => '', 'stepUuid' => '', 'task' => $task ?? null, 'currentAdmin' => $currentAdmin], ['saveData' => false]); ?></template>
                <div class="error_steps app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
            </div></fieldset>
