<?php if ($showCurrentPin ?? false):
    $pinned = ($currentTaskUuid ?? null) === ($task->uuid ?? '');
?>
<span class="task-current-status" data-task-context="<?= (int)($task->is_studio??0)===1?'studio':'activities'; ?>"><span class="task-current-pin" data-task-current-pin role="img" aria-label="<?= esc(lang('backend/tasks.labels.current'),'attr'); ?>" title="<?= esc(lang('backend/tasks.labels.current'),'attr'); ?>" <?= !$pinned?'hidden':''; ?>><i class="fa-solid fa-thumbtack" aria-hidden="true"></i></span>
<?php endif; ?>
<?php $taskStatus = ['value'=>$task->status, 'label'=>'backend/tasks.statuses.' . $task->status]; ?>
<span class="badge task-status" data-task-status="<?= esc($taskStatus['value'], 'attr'); ?>"><?= ui_text($taskStatus['label'], [], false); ?></span>
<?php if ($showCurrentPin ?? false): ?></span><?php endif; ?>
