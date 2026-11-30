<?php
    $taskNotes = []; $stepNotes = [];
    if ($canReadNotes):
        foreach (model(\Modules\Backend\Notes\Models\NotesModel::class)->getTaskNotes($task->uuid) as $note):
            if ($note->deleted_at !== null): continue; endif;
            if ($note->step_uuid !== null): $stepNotes[$note->step_uuid][] = $note;
            else: $taskNotes[] = $note; endif;
        endforeach;
    endif;
?>
<div class="studio-task-body" data-task-detail="<?= esc($task->uuid,'attr'); ?>">
    <div class="card-header rounded-0 d-flex justify-content-between align-items-center"><h2 class="card-title mb-0"><?= ui_text('backend/tasks.panels.generalData',[],false); ?></h2><button type="button" class="btn btn-sm app-btn-secondary" data-task-general-reload><i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.buttons.reload',[],false); ?></button></div>
    <div data-task-general-content>
    <?= view(\Modules\Backend\Tasks\Config\Views::SHOW_GENERAL_DATA_PARTIAL, ['task'=>$task, 'currentAdmin'=>$currentAdmin, 'currentTask'=>$currentTask??null, 'stepNotes'=>$stepNotes, 'action'=>'show', 'studioTaskContext'=>true, 'separateTaskSteps'=>true], ['saveData'=>false]); ?>
    </div>
    <?php
        $imageInstance = 'studio-' . ($task->archived_at === null ? 'active-' : 'archived-') . $task->uuid;
        $taskImages = model(\App\Models\Backend\Components\GalleryOneModel::class)->getImages(['entity'=>'tasks','uuid'=>$task->uuid]);
        $imagesWritable = $task->deleted_at === null && $task->archived_at === null && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_edit');
    ?>
    <div data-studio-task-images="<?= esc($imageInstance, 'attr'); ?>" data-images-task="<?= esc($task->uuid, 'attr'); ?>" data-images-writable="<?= $imagesWritable ? 'true' : 'false'; ?>">
        <form novalidate id="getImages-<?= esc($imageInstance, 'attr'); ?>"></form>
        <?= view(\Modules\Backend\Studio\Config\Views::TASK_IMAGES_PARTIAL, ['task'=>$task,'editing'=>true,'standalone'=>true,'currentAdmin'=>$currentAdmin,'taskImages'=>$taskImages,'imageInstance'=>$imageInstance], ['saveData'=>false]); ?>
    </div>
    <?= view(\Modules\Backend\Tasks\Config\Views::STEPS_PARTIAL, ['task'=>$task,'currentAdmin'=>$currentAdmin,'stepNotes'=>$stepNotes,'action'=>'show','studioTaskContext'=>true], ['saveData'=>false]); ?>
    <?= view(\Modules\Backend\Tasks\Config\Views::NOTES_PANEL_PARTIAL, ['task'=>$task, 'currentAdmin'=>$currentAdmin, 'taskNotes'=>$taskNotes, 'studioTaskContext'=>true], ['saveData'=>false]); ?>
</div>
