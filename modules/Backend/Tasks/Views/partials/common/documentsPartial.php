<?php
    $task = $task ?? null;
    $documentEntity = (($studioTaskContext ?? false) || (int) ($task->is_studio ?? 0) === 1) ? 'studio_tasks' : 'tasks';
    $documents = $task ? model(\App\Models\Backend\Components\DocumentsModel::class)->forOwner($documentEntity, $task->uuid, $currentAdmin) : [];
    $writable = $task ? \Modules\Backend\Tasks\Libraries\TaskImageAccess::canEdit($currentAdmin, $task)
        : \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_add');
    $controls = $task ? \Modules\Backend\Tasks\Libraries\TaskImageAccess::canRead($currentAdmin, $task) && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_edit') : $writable;
?>
<style>
    [data-task-documents][data-documents-writable="false"] [data-documents-select],
    [data-task-documents][data-documents-writable="false"] [data-documents-save] button[type="submit"],
    [data-task-documents][data-documents-writable="false"] [data-document-delete],
    [data-task-documents][data-documents-writable="false"] .card-body:has([data-documents-drop]) { display: none; }
</style>
<div data-task-documents data-documents-writable="<?= $writable ? 'true' : 'false'; ?>">
    <?= view('backend/components/documents/documentsView', ['documentEntity'=>$documentEntity, 'documentUuid'=>$task->uuid ?? '', 'documents'=>$documents, 'standaloneDocuments'=>$standaloneDocuments ?? false, 'canUploadDocuments'=>$controls, 'canDeleteDocuments'=>$controls, 'listOnlyDocuments'=>false], ['saveData'=>false]); ?>
</div>
