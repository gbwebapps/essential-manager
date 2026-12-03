<?php if (empty($relatedItems)): ?>
    <p class="small app-text-muted mb-0"><?= ui_text(empty($relatedApplication->uuid) ? 'backend/applications.related.saveApplicationFirst' : 'backend/applications.related.no' . ($relatedKind === 'task' ? 'Tasks' : 'Notes'), [], false); ?></p>
<?php else: ?>
    <?php foreach ($relatedItems as $relatedItem): ?>
        <?php
            $collapseId = 'application-' . $relatedKind . '-' . $relatedItem->uuid;
            $isTask = $relatedKind === 'task';
            $summary = trim(preg_replace('/\s+/u', ' ', $isTask ? $relatedItem->title : $relatedItem->content));
            $record = $isTask ? ['uuid' => $relatedItem->uuid, 'title' => $relatedItem->title, 'description' => $relatedItem->description, 'status' => $relatedItem->status, 'steps' => $relatedItem->steps] : ['uuid' => $relatedItem->uuid, 'content' => $relatedItem->content];
            $completed = $isTask ? count(array_filter($relatedItem->steps, static fn (object $step): bool => $step->completed)) : 0;
            $draftRecord = ! empty($draftSeed) ? \Modules\Backend\Applications\Models\ApplicationsDraftModel::recordData($relatedItem, $relatedKind) : [];
            if ($isTask && $draftRecord !== []): $draftRecord['image_count'] = (int) ($relatedItem->image_count ?? 0); $draftRecord['document_count'] = (int) ($relatedItem->document_count ?? 0); endif;
            $noteCount = $isTask ? count($relatedItem->notes ?? []) + array_sum(array_map(static fn (object $step): int => count($step->notes ?? []), $relatedItem->steps)) : 0;
            $relatedActions = ($relatedDraft ?? false) && !($relatedReadOnly ?? false)
                ? view(\Modules\Backend\Tasks\Config\Views::DRAFT_ACTIONS_PARTIAL, ['ownerModule'=>'applications', 'relatedKind'=>$relatedKind, 'showActionLabels'=>true, 'draftCanEdit'=>empty($relatedItem->uuid)||$relatedItem->uuid==='preview'||\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin,($isTask?'tasks':'notes').'_edit'), 'draftCanDelete'=>empty($relatedItem->uuid)||$relatedItem->uuid==='preview'||\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin,($isTask?'tasks':'notes').'_delete')], ['saveData'=>false])
                : view(\Modules\Backend\Applications\Config\Views::RELATED_ACTIONS_PARTIAL, [
                'showActionLabels'=>true, 'relatedKind' => $relatedKind, 'isTask' => $isTask, 'record' => $record,
                'relatedReadOnly' => $relatedReadOnly ?? false, 'relatedItem' => $relatedItem,
                'relatedApplication' => $relatedApplication, 'currentAdmin' => $currentAdmin ?? null,
            ], ['saveData' => false]);
        ?>
        <article data-task-context="activities" <?= $isTask ? 'data-task-current="'.(($currentTaskUuid??null)===$relatedItem->uuid?'true':'false').'"' : ''; ?> <?= $isTask ? 'data-related-task-uuid="'.esc($relatedItem->uuid,'attr').'"' : ''; ?> <?= ! empty($draftSeed) ? 'data-draft-record="'.esc(json_encode($draftRecord,JSON_THROW_ON_ERROR),'attr').'"' : ''; ?> class="application-related-item task-related-item" <?= ($relatedDraft ?? false) ? 'data-draft-item="preview"' : ''; ?>>
            <div class="application-related-header task-note-header <?= $isTask ? 'application-task-row-header' : 'd-flex align-items-center gap-1'; ?>">
            <?php if ($isTask): ?><div class="application-task-summary"><?php else: ?>
            <button type="button" id="<?= esc($collapseId,'attr'); ?>-toggle" class="application-related-toggle task-related-toggle flex-grow-1" data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId,'attr'); ?>" aria-controls="<?= esc($collapseId,'attr'); ?>" aria-expanded="false">
            <?php endif; ?>
                <?php if ($isTask): ?><?= view(\Modules\Backend\Template\Config\Views::LIST_COVER_PARTIAL, ['imageRecord'=>$relatedItem], ['saveData'=>false]); ?><?php endif; ?>
                <?php if (!$isTask): ?><i class="fa-solid fa-chevron-right" aria-hidden="true"></i><?php endif; ?>
                <span class="application-related-summary task-related-summary">
                    <span class="application-related-title task-related-title fw-bold <?= !$isTask ? 'text-truncate' : ''; ?>"><?= esc($isTask ? $summary : (mb_strlen($summary)>50 ? mb_substr($summary,0,49).'…' : $summary)); ?></span>
                    <?php if ($isTask): ?>
                        <span class="application-related-meta task-related-meta app-text-muted">
                            <?= view(\Modules\Backend\Tasks\Config\Views::STATUS_PARTIAL,['task'=>$relatedItem,'currentTaskUuid'=>$currentTaskUuid??null,'showCurrentPin'=>true],['saveData'=>false]); ?>
                            <?= view(\Modules\Backend\Tasks\Config\Views::PROGRESS_PARTIAL, ['completedSteps' => $completed, 'totalSteps' => count($relatedItem->steps)], ['saveData' => false]); ?>
                            <?= view(\Modules\Backend\Tasks\Config\Views::ATTACHMENTS_META_PARTIAL, ['noteCount'=>$noteCount,'imageCount'=>$relatedItem->image_count ?? 0,'documentCount'=>$relatedItem->document_count ?? 0,'createdAt'=>$relatedItem->created_at ?? null,'showNotes'=>\App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null,'notes_show') || (($relatedDraft ?? false) && \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null,'notes_add'))], ['saveData'=>false]); ?>
                        </span>
                    <?php endif; ?>
                </span>
            <?php if ($isTask): ?></div><?php else: ?></button><?php endif; ?>
                <div class="task-note-actions d-flex flex-row <?= $isTask ? 'flex-wrap application-task-row-actions' : 'flex-nowrap'; ?> justify-content-end align-items-center gap-1 flex-shrink-0 pe-2">
                    <?php if ($isTask): ?>
                        <?= view(\Modules\Backend\Template\Config\Views::OWNER_TASK_ACTIONS_PARTIAL, ['workActionLabel'=>'backend/tasks.actions.work','ownerModule'=>'applications','ownerUuid'=>$relatedApplication->uuid ?? '', 'relatedTask'=>$relatedItem,'relatedReadOnly'=>$relatedReadOnly ?? false,'relatedDraft'=>$relatedDraft ?? false,'currentTaskUuid'=>$currentTaskUuid ?? null,'currentAdmin'=>$currentAdmin ?? null], ['saveData'=>false]); ?>
                    <?php if (($relatedDraft??false) || \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin??null,'tasks_show') || \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin??null,'tasks_edit')): ?>
                    <button type="button" class="btn btn-link btn-sm p-1 border-0 shadow-none task-record-link text-nowrap" data-application-detail-open <?= ($relatedDraft??false) ? 'data-draft-id="preview"' : ''; ?>><i class="fa-solid fa-eye fa-fw" aria-hidden="true"></i> <?= ui_text('backend/tasks.actions.show',[],false); ?></button>
                    <?php endif; ?>
                    <?php else: ?>
                    <button type="button" id="<?= esc($collapseId, 'attr'); ?>-read" class="btn btn-link btn-sm p-1 border-0 shadow-none task-record-link text-nowrap" data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId, 'attr'); ?>" aria-controls="<?= esc($collapseId, 'attr'); ?>" aria-expanded="false"><?= ui_text('backend/tasks.actions.readNote', [], false); ?></button>
                    <?php endif; ?>
                    <?= $relatedActions; ?>
                </div>
            </div>
            <?php if (!$isTask): ?>
            <div id="<?= esc($collapseId,'attr'); ?>" class="collapse" role="region" aria-labelledby="<?= esc($collapseId,'attr'); ?>-toggle">
                <div class="application-related-detail task-related-detail"><?= view(\Modules\Backend\Notes\Config\Views::DETAIL_PARTIAL,['note'=>$relatedItem]); ?></div>
            </div>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
