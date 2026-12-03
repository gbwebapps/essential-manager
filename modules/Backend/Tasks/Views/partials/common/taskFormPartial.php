<?php $editing = ! empty($task->uuid); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::GENERAL_FIELDS_PARTIAL, $this->data, ['saveData'=>false]); ?>
<?= view(\Modules\Backend\Template\Config\Views::ENTITY_IMAGES_PARTIAL, ['task'=>$task ?? null,'editing'=>$editing,'taskImages'=>$taskImages ?? [],'currentAdmin'=>$currentAdmin], ['saveData'=>false]); ?>
<?= view('Modules\Backend\Tasks\Views\partials\common\documentsPartial', ['task'=>$task ?? null,'currentAdmin'=>$currentAdmin,'studioTaskContext'=>$studioTaskContext ?? false], ['saveData'=>false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::EDITOR_SECTIONS_PARTIAL, ['task'=>$task ?? null, 'currentAdmin'=>$currentAdmin, 'editing'=>$editing, 'stepNotes'=>$stepNotes ?? [], 'taskNotes'=>$taskNotes ?? []], ['saveData'=>false]); ?>
