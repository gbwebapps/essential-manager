<?php $editing = ! empty($task->uuid); ?>
<div class="card-body task-general-fields">
    <div class="row">
        <div class="col-12 col-lg-6">
            <?= view(\Modules\Backend\Tasks\Config\Views::TITLE_FIELD_PARTIAL, ['task' => $task ?? null, 'fieldPrefix' => ''], ['saveData' => false]); ?>
        </div>
        <div class="col-12 col-lg-6">
            <div class="mb-2">
                <label for="task-context" class="form-label required-field"><i class="fa-solid fa-folder-tree fa-fw me-1" aria-hidden="true"></i><?= ui_text(($studioTaskContext ?? false) ? 'backend/studio.title' : 'backend/tasks.labels.context', [], false); ?></label>
                <?php if ($editing || ($studioTaskContext ?? false)): ?>
                    <input type="text" id="task-context" class="form-control" disabled value="<?= esc(($studioTaskContext ?? false) ? lang('backend/studio.title') : \Modules\Backend\Tasks\Libraries\TasksClass::contextLabel($task), 'attr'); ?>">
                    <input type="hidden" name="context" value="<?= esc(($studioTaskContext ?? false) ? 'studio' : ($task->project_uuid !== null ? 'project:' . $task->project_uuid : 'application:' . $task->application_uuid), 'attr'); ?>">
                <?php else: ?>
                    <select name="context" id="task-context" class="form-select" aria-required="true">
                        <option value=""><?= ui_text('backend/tasks.labels.chooseContext', [], false); ?></option>
                        <?php foreach (['project', 'application'] as $kind): ?>
                            <optgroup label="<?= esc(lang('backend/tasks.labels.' . $kind), 'attr'); ?>">
                                <?php foreach ($ownerOptions as $owner): if ($owner->kind !== $kind): continue; endif; ?>
                                    <option value="<?= esc($owner->value, 'attr'); ?>"><?= esc($owner->label); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <div class="error_context app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
            </div>
        </div>
        <?php if ($studioTaskContext ?? false): ?>
        <div class="col-12 col-lg-6">
            <div class="mb-2">
                <label for="studio-reference" class="form-label"><i class="fa-solid fa-link fa-fw me-1" aria-hidden="true"></i><?= ui_text('backend/studio.reference', [], false); ?></label>
                <select name="reference" id="studio-reference" class="form-select">
                    <option <?= ui_binding('backend/studio.noReference', 'text', [], false); ?> value=""><?= esc(lang('backend/studio.noReference')); ?></option>
                    <?php $referenceValue = $task->reference->value ?? ''; $referenceFound = false; ?>
                    <?php foreach ($ownerOptions as $option): ?>
                        <?php if ($option->value === $referenceValue): $referenceFound = true; endif; ?>
                        <option value="<?= esc($option->value, 'attr'); ?>" <?= $option->value === $referenceValue ? 'selected' : ''; ?>><?= esc($option->label); ?></option>
                    <?php endforeach; ?>
                    <?php if ($referenceValue !== '' && ! $referenceFound): ?><option value="<?= esc($referenceValue, 'attr'); ?>" selected><?= ui_text('backend/studio.retainedReference', [], false); ?></option><?php endif; ?>
                </select>
                <div class="error_reference app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
            </div>
        </div>
        <?php endif; ?>
        <div class="col-12 col-lg-6">
                <?= view('Modules\Backend\Checklists\Views\partials\common\pickerPartial', ['currentAdmin' => $currentAdmin ?? null], ['saveData' => false]); ?>
        </div>
        <div class="col-12 col-lg-6">
            <?= view(\Modules\Backend\Tasks\Config\Views::STATUS_FIELD_PARTIAL, ['task' => $task ?? null, 'editing' => $editing, 'fieldPrefix' => '', 'modalStatus' => false], ['saveData' => false]); ?>
        </div>
        <div class="col-12">
            <?= view(\Modules\Backend\Tasks\Config\Views::DESCRIPTION_FIELD_PARTIAL, ['task' => $task ?? null, 'fieldPrefix' => ''], ['saveData' => false]); ?>
        </div>
        <?php if ( ! $editing): ?>
            <div class="col-12"><div class="error_payload app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div></div>
        <?php endif; ?>
    </div>
</div>
<?php if ($studioTaskContext ?? false): ?>
<?= view(\Modules\Backend\Studio\Config\Views::TASK_IMAGES_PARTIAL, ['task'=>$task ?? null,'editing'=>$editing,'taskImages'=>$taskImages ?? []], ['saveData'=>false]); ?>
<?php endif; ?>
<?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_SECTIONS_PARTIAL, ['task'=>$task ?? null, 'currentAdmin'=>$currentAdmin, 'editing'=>$editing, 'stepNotes'=>$stepNotes ?? [], 'taskNotes'=>$taskNotes ?? []], ['saveData'=>false]); ?>
