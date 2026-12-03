<?php
    $validTask = preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $relatedTask->uuid ?? '') === 1;
    $activeTask = ($relatedTask->deleted_at ?? null) === null && ($relatedTask->archived_at ?? null) === null;
    $canRead = \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_show');
?>
<?php if ($validTask && $activeTask && $canRead && ! ($relatedReadOnly ?? false) && ! empty($ownerUuid)):
    $version = $relatedTask->version ?? \Modules\Backend\Tasks\Models\TasksModel::taskVersion($relatedTask);
?>
    <?php foreach (['setCurrentTask'=>'tasks_set_current','archiveTask'=>'tasks_archive'] as $taskAction=>$permission):
        if (! \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, $permission)): continue; endif;
        $work = $taskAction === 'setCurrentTask';
        if ($work && $relatedTask->status === 'completed'): continue; endif;
    ?>
        <form novalidate method="post" class="d-inline-flex m-0" data-owner-task-action="<?= $taskAction; ?>" data-save-first="<?= esc(lang('backend/tasks.messages.saveBeforeAction'),'attr'); ?>" <?= $work && ($currentTaskUuid ?? null) === $relatedTask->uuid ? 'hidden' : ''; ?> <?= ! $work ? 'data-confirm="'.esc(lang('backend/tasks.archive.confirmArchive'),'attr').'"' : ''; ?>>
            <input type="hidden" name="uuid" value="<?= esc($relatedTask->uuid,'attr'); ?>">
            <input type="hidden" name="<?= esc($ownerModule === 'projects' ? 'project_uuid' : 'application_uuid','attr'); ?>" value="<?= esc($ownerUuid,'attr'); ?>">
            <input type="hidden" name="version" value="<?= esc($version,'attr'); ?>">
            <input type="hidden" name="context" value="<?= ($relatedDraft ?? false) ? 'edit' : 'show'; ?>">
            <button type="submit" class="btn btn-link btn-sm p-1 border-0 shadow-none task-record-link text-nowrap"><i class="fa-solid fa-<?= $work ? 'play' : 'box-archive'; ?> fa-fw" aria-hidden="true"></i><span> <?= ui_text($work ? ($workActionLabel ?? 'backend/tasks.actions.workWith') : 'backend/tasks.archive.action',[],false); ?></span></button>
        </form>
    <?php endforeach; ?>
<?php endif; ?>
