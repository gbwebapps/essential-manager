<?php
    // Espone soltanto note autorizzate e i dati necessari al controllo di concorrenza.
    $editorNotes = [];
    if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_show')):
        foreach ($initialNotes ?? [] as $editorNote):
            $editorNotes[] = ['uuid'=>$editorNote->uuid, 'content'=>$editorNote->content, 'version'=>hash('sha256', $editorNote->content)];
        endforeach;
    endif;
?>
<div class="task-modal-note-group" data-modal-note-group data-initial-notes="<?= esc(json_encode($editorNotes, JSON_THROW_ON_ERROR), 'attr'); ?>" <?= ($noteGroupForStep ?? true) ? 'data-step-note-items' : ''; ?>>
    <div data-modal-note-list></div>
    <div class="app-text-danger fw-bold small" data-modal-note-errors aria-live="polite" hidden></div>
</div>
