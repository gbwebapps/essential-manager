<article data-task-context="studio" data-task-current="<?= ($currentTask->uuid??null)===$studioTask->uuid?'true':'false'; ?>" class="card studio-panel studio-task-panel <?= ($currentTask->uuid ?? null) === $studioTask->uuid ? 'studio-current-task' : ''; ?>" data-studio-task="<?= esc($studioTask->uuid, 'attr'); ?>" data-task-title="<?= esc($studioTask->title, 'attr'); ?>">
    <div class="card-header studio-panel-heading studio-task-row-heading">
        <div class="studio-task-summary">
            <?= view(\Modules\Backend\Template\Config\Views::LIST_COVER_PARTIAL, ['imageRecord'=>$studioTask], ['saveData'=>false]); ?>
            <span class="studio-task-heading-text"><span class="studio-task-title fw-bold"><?= esc($studioTask->title); ?></span><span class="studio-task-meta">
                <?= view(\Modules\Backend\Tasks\Config\Views::STATUS_PARTIAL, ['task' => $studioTask, 'currentTask' => $currentTask ?? null, 'currentTaskUuid'=>$currentTask->uuid??null, 'showCurrentPin'=>true], ['saveData' => false]); ?>
                <?= view(\Modules\Backend\Tasks\Config\Views::PROGRESS_PARTIAL, ['completedSteps' => $studioTask->completed_count, 'totalSteps' => $studioTask->step_count], ['saveData' => false]); ?>
                <?= view(\Modules\Backend\Tasks\Config\Views::ATTACHMENTS_META_PARTIAL, ['noteCount'=>$studioTask->note_count,'imageCount'=>$studioTask->image_count ?? 0,'documentCount'=>$studioTask->document_count ?? 0,'createdAt'=>$studioTask->created_at,'showNotes'=>$canReadNotes], ['saveData'=>false]); ?>
            </span></span>
        </div>
        <div class="studio-panel-actions studio-task-row-actions">
            <?php if ($studioTask->archived_at === null && $canReadTaskDetails && ($currentTask->uuid ?? null) !== $studioTask->uuid && $studioTask->status !== 'completed' && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_set_current')): ?>
                <form novalidate class="task-action" data-endpoint="setCurrent">
                    <input type="hidden" name="uuid" value="<?= esc($studioTask->uuid, 'attr'); ?>">
                    <button type="submit" class="btn btn-link btn-sm task-record-link"><i class="fa-solid fa-play me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.work', [], false); ?></button>
                </form>
            <?php endif; ?>

            <?= view('Modules\Backend\Tasks\Views\partials\common\archiveActionPartial', ['archiveButtonClass'=>'btn btn-link btn-sm task-record-link','task'=>$studioTask,'currentAdmin'=>$currentAdmin], ['saveData'=>false]); ?>
            <?php if (\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin, 'tasks_show')): ?><a class="btn btn-link btn-sm task-record-link" href="<?= esc(base_url('backend/studio/tasks/show/' . $studioTask->uuid), 'attr'); ?>"><i class="fa-solid fa-eye me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.show', [], false); ?></a><?php endif; ?>
            <?php if ($studioTask->archived_at === null && $canEditTasks): ?><a class="btn btn-link btn-sm task-record-link" href="<?= esc(base_url('backend/studio/tasks/edit/' . $studioTask->uuid), 'attr'); ?>"><i class="fa-solid fa-pen me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.edit', [], false); ?></a><?php endif; ?>
            <?php if (($canDeleteTasks ?? false)): ?><form novalidate method="post" data-studio-delete-task data-confirm="<?= esc(lang('backend/studio.confirmTaskDelete'), 'attr'); ?>"><input type="hidden" name="uuid" value="<?= esc($studioTask->uuid, 'attr'); ?>"><button type="submit" class="btn btn-link btn-sm task-record-link app-text-danger"><i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i><?= ui_text('backend/tasks.actions.softDelete', [], false); ?></button></form><?php endif; ?>
        </div>
    </div>
    <?php if ( ! empty($studioTask->reference)): ?><div class="px-3 py-1 border-top"><?= view('Modules\Backend\Studio\Views\partials\referencePartial', ['task' => $studioTask, 'currentAdmin' => $currentAdmin], ['saveData' => false]); ?></div><?php endif; ?>
</article>
