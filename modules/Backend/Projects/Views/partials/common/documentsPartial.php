<?php
    $documents = $project ? model(\App\Models\Backend\Components\DocumentsModel::class)->forOwner('projects', $project->uuid, $currentAdmin) : [];
    $writable = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, $project ? 'projects_edit' : 'projects_add') && ($project->deleted_at ?? null) === null;
?>
<div data-project-documents>
    <?= view('backend/components/documents/documentsView', ['documentEntity'=>'projects', 'documentUuid'=>$project->uuid ?? '', 'documents'=>$documents, 'standaloneDocuments'=>$standaloneDocuments ?? false, 'canUploadDocuments'=>$writable, 'canDeleteDocuments'=>$writable, 'listOnlyDocuments'=>false], ['saveData'=>false]); ?>
</div>
