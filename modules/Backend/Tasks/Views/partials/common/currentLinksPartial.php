<?php $taskLinksBase = $taskLinksRouteBase ?? ((int) ($taskLinkRecord->is_studio ?? 0) === 1 ? 'backend/studio/tasks/' : 'backend/tasks/'); ?>
<?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_show') || \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_edit')): ?>
<div class="task-current-links">
    <?php foreach (['show'=>'eye','edit'=>'pen'] as $taskLinkAction=>$taskLinkIcon): ?>
        <?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'tasks_'.$taskLinkAction)): ?>
        <a href="<?= esc(base_url($taskLinksBase.$taskLinkAction.'/'.$taskLinkRecord->uuid), 'attr'); ?>"><i class="fa-<?= $taskLinkAction === 'show' ? 'regular' : 'solid'; ?> fa-<?= $taskLinkIcon; ?> me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.'.$taskLinkAction, [], false); ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endif; ?>
