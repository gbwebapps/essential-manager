<?php
    $section = $detailSection ?? 'all';
    $isDraft = $detailEditing ?? false;
    $persisted = $task->uuid !== '';
    $imageInstance = 'application-detail-' . ($persisted ? $task->uuid : bin2hex(random_bytes(6)));
    $writable = ! $detailReadOnly && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, $persisted ? 'tasks_edit' : 'tasks_add');
    $stepCount = count($task->steps);
    $canNotes = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'notes_show') || ($isDraft && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'notes_add'));
    $shortcut = static fn (string $area): string => 'data-application-detail-edit="'.esc($area,'attr').'" data-bs-toggle="modal" data-bs-target="#applications-add-task-modal" data-application-uuid="'.esc($detailApplication->uuid,'attr').'" data-task-uuid="'.esc($task->uuid,'attr').'"';
?>
<?php if ($section === 'all'): ?>
<div class="application-task-detail" data-application-task-detail="<?= esc($task->uuid,'attr'); ?>" data-detail-instance="<?= esc($imageInstance,'attr'); ?>">
<?php endif; ?>
<?php if (in_array($section,['all','general'],true)): ?>
<section data-application-detail-section="general">
    <div class="card-header rounded-0 d-flex flex-wrap gap-2 justify-content-between align-items-center"><h2 class="card-title mb-0"><?= ui_text('backend/tasks.panels.generalData',[],false); ?></h2><button type="button" class="btn btn-sm app-btn-secondary" data-application-detail-reload="general"><?= view('components/panelReloadIcon',[]); ?><?= ui_text('backend/tasks.buttons.reload',[],false); ?></button></div>
    <?= view(\Modules\Backend\Tasks\Config\Views::SHOW_GENERAL_DATA_PARTIAL,['task'=>$task,'currentAdmin'=>$currentAdmin,'currentTask'=>$currentTask??null,'showTaskActions'=>false],['saveData'=>false]); ?>
</section>
<?php endif; ?>
<?php if ($section === 'all'): ?>
<div data-application-detail-images>
    <form novalidate id="getImages-<?= esc($imageInstance,'attr'); ?>"></form>
    <?= view(\Modules\Backend\Template\Config\Views::ENTITY_IMAGES_PARTIAL,['task'=>$task,'editing'=>$persisted,'standalone'=>!$isDraft,'taskImages'=>$detailImages,'imageInstance'=>$imageInstance,'currentAdmin'=>$currentAdmin],['saveData'=>false]); ?>
</div>
<div data-application-detail-documents>
    <?= view('backend/components/documents/documentsView',['documentEntity'=>'tasks','documentUuid'=>$task->uuid,'documents'=>$detailDocuments,'standaloneDocuments'=>!$isDraft,'canUploadDocuments'=>$writable,'canDeleteDocuments'=>$writable,'listOnlyDocuments'=>false],['saveData'=>false]); ?>
</div>
<?php endif; ?>
<?php if (in_array($section,['all','steps'],true)): ?>
<section data-application-detail-section="steps">
    <div class="card-header rounded-0 d-flex flex-wrap gap-2 justify-content-between align-items-center"><h2 class="card-title mb-0"><?= ui_text('backend/tasks.panels.steps',[],false); ?></h2><div class="d-flex gap-1">
        <?php if ($writable): ?><button type="button" class="btn btn-sm app-btn-secondary" <?= $shortcut('steps'); ?>><i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.addStep',[],false); ?></button><?php endif; ?>
        <button type="button" class="btn btn-sm app-btn-secondary" data-application-detail-reload="steps"><?= view('components/panelReloadIcon',[]); ?><?= ui_text('backend/tasks.buttons.reload',[],false); ?></button>
    </div></div>
    <div class="card-body">
    <?php if ($task->steps === []): ?><p class="small app-text-muted mb-0"><?= ui_text('backend/tasks.related.emptyLinkedSteps',[],false); ?></p><?php else: ?>
        <ol class="owner-task-steps" <?= $writable ? 'data-owner-step-sort data-task-uuid="'.esc($task->uuid,'attr').'" data-step-order-version="'.esc(\Modules\Backend\Tasks\Models\TasksModel::stepsOrderVersion($task->steps),'attr').'"':''; ?>>
        <?php foreach ($task->steps as $position=>$step): $checkboxId=$imageInstance.'-step-'.$position; ?>
            <li class="owner-task-step" data-owner-step="<?= esc($step->uuid??'','attr'); ?>" data-owner-step-index="<?= $position; ?>">
                <div class="owner-step-row <?= $writable?'has-owner-sort':''; ?>">
                    <?php if ($writable): ?><?= view(\Modules\Backend\Tasks\Config\Views::STEP_DRAG_HANDLE_PARTIAL,['stepDragDisabled'=>$stepCount<2],['saveData'=>false]); ?><?php endif; ?>
                    <span class="task-step-number" aria-hidden="true"><?= $position+1; ?></span>
                    <form novalidate class="form-check form-switch m-0 p-0" <?= !$isDraft?'data-owner-step-form':''; ?>>
                        <input type="hidden" name="uuid" value="<?= esc($task->uuid,'attr'); ?>"><input type="hidden" name="step_uuid" value="<?= esc($step->uuid??'','attr'); ?>">
                        <input id="<?= esc($checkboxId,'attr'); ?>" type="checkbox" role="switch" class="form-check-input m-0" name="completed" value="1" <?= !$isDraft?'data-owner-step-completion':''; ?> <?= $step->completed?'checked':''; ?> <?= $isDraft||$detailReadOnly||!\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin,'tasks_complete')?'disabled':''; ?>>
                    </form>
                    <label class="owner-step-label <?= $step->completed?'app-text-muted text-decoration-line-through':''; ?>" for="<?= esc($checkboxId,'attr'); ?>"><?= esc($step->title); ?></label>
                </div>
                <?php if ($canNotes && ($step->notes??[])!==[]): ?><div class="owner-step-notes">
                    <?php foreach ($step->notes as $noteIndex=>$note): ?><?= view('Modules\Backend\Tasks\Views\partials\common\bodyNotePartial',['note'=>$note,'noteKey'=>$imageInstance.'-step-'.$position.'-'.$noteIndex],['saveData'=>false]); ?><?php endforeach; ?>
                </div><?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($canNotes && in_array($section,['all','notes'],true)): ?>
<section data-application-detail-section="notes">
    <div class="card-header rounded-0 d-flex flex-wrap gap-2 justify-content-between align-items-center"><h2 class="card-title mb-0"><?= ui_text('backend/tasks.panels.taskNotes',[],false); ?></h2><div class="d-flex gap-1">
        <?php if ($writable && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin,'notes_add')): ?><button type="button" class="btn btn-sm app-btn-secondary" <?= $shortcut('notes'); ?>><i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.addNote',[],false); ?></button><?php endif; ?>
        <button type="button" class="btn btn-sm app-btn-secondary" data-application-detail-reload="notes"><?= view('components/panelReloadIcon',[]); ?><?= ui_text('backend/tasks.buttons.reload',[],false); ?></button>
    </div></div>
    <div class="card-body">
        <?php if (($task->notes??[])===[]): ?><p class="small app-text-muted mb-0"><?= ui_text('backend/tasks.related.noNotes',[],false); ?></p><?php else: ?>
            <?php foreach ($task->notes as $noteIndex=>$note): ?><?= view('Modules\Backend\Tasks\Views\partials\common\bodyNotePartial',['note'=>$note,'noteKey'=>$imageInstance.'-note-'.$noteIndex],['saveData'=>false]); ?><?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($section === 'all'): ?></div><?php endif; ?>
