<style>
    .task-general-fields .error_payload:not([data-validation-alert-token]) { display: none; }
    .task-editor-section > .card-header [data-task-editor-actions] { margin-top: 0 !important; justify-content: flex-end; min-width: 0; }
    .task-editor-section > .card-header h2 { flex-shrink: 0; }
    .task-editor-section > .card-header button { white-space: nowrap; }
    .task-editor-section .error_steps:not([data-validation-alert-token]) { display: none; }
    .task-editor-section [data-related-items] > p { display: none; }
</style>
<?= view(\Modules\Backend\Tasks\Config\Views::STEPS_EDITOR_PARTIAL, ['task'=>$task ?? null, 'currentAdmin'=>$currentAdmin, 'editing'=>$editing, 'stepNotes'=>$stepNotes ?? []], ['saveData'=>false]); ?>

<?= view(\Modules\Backend\Tasks\Config\Views::NOTES_EDITOR_FIELD_PARTIAL, ['task'=>$task ?? null, 'currentAdmin'=>$currentAdmin,  'taskNotes'=>$taskNotes, 'sectionPanel'=>true], ['saveData'=>false]); ?>
