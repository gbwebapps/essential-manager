<style>
    [data-application-task-documents] .card-header { min-block-size: 3.25rem; padding: .625rem 1rem; }
</style>
<div data-application-task-documents>
    <?= view('backend/components/documents/documentsView', ['documentEntity'=>'tasks', 'documentUuid'=>'', 'documents'=>[], 'standaloneDocuments'=>false, 'canUploadDocuments'=>true, 'canDeleteDocuments'=>true, 'listOnlyDocuments'=>false], ['saveData'=>false]); ?>
    <template data-task-documents-reload-template><button type="button" class="btn btn-sm app-btn-secondary" data-documents-reload hidden><?= view('components/panelReloadIcon', []); ?><?= ui_text('backend/components/documents.buttons.reload'); ?></button></template>
</div>
