            <fieldset class="m-0 task-editor-field task-editor-section" data-checklist-steps-panel data-context="edit" data-task-steps data-standalone="true" data-field-prefix="checklists-main" data-step-label="<?= esc(lang('backend/tasks.labels.step'), 'attr'); ?>">
                <div class="card-header rounded-0 d-flex justify-content-between align-items-center gap-2" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
                    <h2 class="card-title mb-0"><?= ui_text('backend/checklists.labels.steps', [], false); ?></h2>
                    <div class="d-flex flex-wrap gap-1">
                        <button type="button" class="btn btn-sm app-btn-secondary" data-task-step-add><i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.addStep', [], false); ?></button>
                        <?php if (!empty($checklist->uuid)): ?><button type="button" class="btn btn-sm app-btn-secondary" data-checklist-steps-reload><i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i><?= ui_text('backend/checklists.buttons.reload', [], false); ?></button><?php endif; ?>
                    </div>
                </div>
                <div class="card-body">

                <div data-task-step-list>
                    <?php foreach ($checklist->steps ?? [(object) ['title' => '']] as $stepIndex => $step): ?>
                        <?= view(\Modules\Backend\Checklists\Config\Views::STEP_PARTIAL, ['stepIndex' => $stepIndex, 'stepUuid' => $step->uuid ?? '', 'stepTitle' => $step->title], ['saveData' => false]); ?>
                    <?php endforeach; ?>
                </div>
                <template data-task-step-template><?= view(\Modules\Backend\Checklists\Config\Views::STEP_PARTIAL, ['stepIndex' => '__new__', 'stepUuid' => '', 'stepTitle' => ''], ['saveData' => false]); ?></template>
                <div class="error_steps step-editor-feedback app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
                </div>
            </fieldset>
