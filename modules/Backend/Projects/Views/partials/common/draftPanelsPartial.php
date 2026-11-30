<?php
    $draftMessages = [];
    foreach (['notice', 'unnamedProject', 'addButton', 'updateButton', 'updatedFeedback', 'removeConfirm', 'noTasks', 'noNotes'] as $draftKey):
        $draftMessages[$draftKey] = lang('backend/projects.draft.' . $draftKey);
    endforeach;
    if (($action ?? '') === 'edit'):
        $draftMessages['noTasks'] = lang('backend/projects.related.noTasks');
        $draftMessages['noNotes'] = lang('backend/projects.related.noNotes');
    endif;
    $draftMessages['reloadError'] = lang('backend/projects.related.reloadError');
?>
<div data-project-uuid="<?= esc($project->uuid ?? '','attr'); ?>" data-project-draft-root data-draft-messages="<?= esc(json_encode($draftMessages, JSON_THROW_ON_ERROR), 'attr'); ?>">
    <?= $this->include(\Modules\Backend\Projects\Config\Views::RELATED_PANELS_PARTIAL); ?>
</div>
