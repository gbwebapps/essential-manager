<?php
    $documents = $application ? model(\App\Models\Backend\Components\DocumentsModel::class)->forOwner('applications', $application->uuid, $currentAdmin) : [];
    $writable = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, $application ? 'applications_edit' : 'applications_add') && ($application->deleted_at ?? null) === null && ($application->project_deleted_at ?? null) === null;
?>
<div data-application-documents>
    <?= view('backend/components/documents/documentsView', ['documentEntity'=>'applications', 'documentUuid'=>$application->uuid ?? '', 'documents'=>$documents, 'standaloneDocuments'=>$standaloneDocuments ?? false, 'canUploadDocuments'=>$writable, 'canDeleteDocuments'=>$writable, 'listOnlyDocuments'=>false], ['saveData'=>false]); ?>
</div>
