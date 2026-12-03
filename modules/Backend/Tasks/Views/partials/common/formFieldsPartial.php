<?php
    $fieldPrefix = $fieldPrefix ?? 'task';
?>
<div class="task-modal-sections">
    <div class="card-header rounded-0">
        <h2 class="card-title mb-0"><?= ui_text('backend/tasks.panels.generalData', [], false); ?></h2>
    </div>
    <div class="card-body task-modal-general-fields">
        <div class="row">
            <div class="col-12 col-lg-6">
                <?= view(\Modules\Backend\Tasks\Config\Views::TITLE_FIELD_PARTIAL, ['fieldPrefix' => $fieldPrefix, 'task' => $task ?? null], ['saveData' => false]); ?>
            </div>
            <div class="col-12 col-lg-6">
                <?= view(\Modules\Backend\Tasks\Config\Views::OWNER_FIELD_PARTIAL, ['fieldPrefix' => $fieldPrefix, 'taskOwnerName' => $taskOwnerName ?? ''], ['saveData' => false]); ?>
            </div>
            <div class="col-12 col-lg-6">
                <?= view('Modules\Backend\Checklists\Views\partials\common\pickerPartial', ['currentAdmin' => $currentAdmin ?? null, 'pickerId' => $fieldPrefix . '-checklist'], ['saveData' => false]); ?>
            </div>
            <div class="col-12 col-lg-6">
                <?= view(\Modules\Backend\Tasks\Config\Views::STATUS_FIELD_PARTIAL, ['fieldPrefix' => $fieldPrefix, 'modalStatus' => true], ['saveData' => false]); ?>
            </div>
            <div class="col-12">
                <?= view(\Modules\Backend\Tasks\Config\Views::DESCRIPTION_FIELD_PARTIAL, ['fieldPrefix' => $fieldPrefix, 'task' => $task ?? null], ['saveData' => false]); ?>
            </div>
        </div>
    </div>
    <?php if (isset($taskImagesPartial)): ?>
        <?= view($taskImagesPartial, ['ownerModule'=>$taskImagesModule], ['saveData'=>false]); ?>
    <?php endif; ?>
    <?php if (isset($taskDocumentsPartial)): ?>
        <?= view($taskDocumentsPartial, [], ['saveData'=>false]); ?>
    <?php endif; ?>
    <fieldset class="m-0 task-editor-field task-editor-section" data-task-editor-section aria-labelledby="<?= esc($fieldPrefix, 'attr'); ?>-steps-heading" data-task-steps data-optional-steps="true" data-field-prefix="<?= esc($fieldPrefix, 'attr'); ?>" data-step-label="<?= esc(lang('backend/tasks.labels.step'), 'attr'); ?>">
        <div class="card-header rounded-0 d-flex justify-content-between align-items-center gap-2">
            <h2 class="card-title mb-0" id="<?= esc($fieldPrefix, 'attr'); ?>-steps-heading"><?= ui_text('backend/tasks.labels.steps', [], false); ?></h2>
            <?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_ACTIONS_PARTIAL, ['currentAdmin'=>$currentAdmin ?? null, 'showAddStepAction'=>true, 'showAddNoteAction'=>false], ['saveData'=>false]); ?>
        </div>
        <div class="card-body">
            <div data-task-step-list>
                <?php foreach ($task->steps ?? [] as $stepIndex => $taskStep): ?>
                    <?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_STEP_PARTIAL, ['currentAdmin'=>$currentAdmin ?? null, 'fieldPrefix'=>$fieldPrefix, 'stepIndex'=>$stepIndex, 'stepTitle'=>$taskStep->title, 'stepUuid'=>$taskStep->uuid ?? '', 'task'=>null], ['saveData'=>false]); ?>
                <?php endforeach; ?>
            </div>
            <p class="small mb-0" data-editor-empty="steps" <?= ! empty($task->steps) ? 'hidden' : ''; ?>><?= ui_text('backend/tasks.related.emptyStepsDraft', [], false); ?></p>
            <template data-task-step-template><?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_STEP_PARTIAL, ['currentAdmin'=>$currentAdmin ?? null, 'fieldPrefix'=>$fieldPrefix, 'stepIndex'=>'__new__', 'stepTitle'=>'', 'stepUuid'=>'', 'task'=>null], ['saveData'=>false]); ?></template>
            <div class="app-text-danger fw-bold small" data-work-field-error="steps" aria-live="polite"></div>
        </div>
    </fieldset>
    <?= view(\Modules\Backend\Tasks\Config\Views::NOTES_EDITOR_FIELD_PARTIAL, ['task'=>null, 'currentAdmin'=>$currentAdmin ?? null, 'taskNotes'=>[], 'sectionPanel'=>true], ['saveData'=>false]); ?>
</div>
