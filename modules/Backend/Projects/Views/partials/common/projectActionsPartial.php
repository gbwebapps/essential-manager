<?= view(\Modules\Backend\Template\Config\Views::MODAL_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::MODAL_EDITOR_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::STEPS_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::SECTION_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?= view(\Modules\Backend\Tasks\Config\Views::ACTION_LINKS_STYLE_PARTIAL, [], ['saveData' => false]); ?>
<?php foreach (['task', 'note'] as $projectAction): ?>
    <div class="modal fade transfer-modal manager-work-modal projects-related-modal <?= $projectAction === 'task' ? 'task-modal-complete' : ''; ?>" id="projects-add-<?= $projectAction; ?>-modal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="projects-add-<?= $projectAction; ?>-title" aria-hidden="true" data-project-action-modal data-save-label="<?= esc(lang('backend/projects.buttons.sendData'), 'attr'); ?>" data-project-action-kind="<?= $projectAction; ?>" data-draft-mode="<?= in_array($action ?? '', ['add','edit'],true) ? 'true' : 'false'; ?>" data-add-title="<?= esc(lang('backend/' . ($projectAction === 'task' ? 'tasks' : 'notes') . '.titles.add'), 'attr'); ?>" data-edit-title="<?= esc(lang('backend/' . ($projectAction === 'task' ? 'tasks' : 'notes') . '.titles.edit'), 'attr'); ?>" data-project-uuid="<?= esc($project->uuid ?? '', 'attr'); ?>" data-project-name="<?= esc($project->name ?? '', 'attr'); ?>" data-no-changes="<?= esc(lang('backend/projects.messages.noDataChanged'), 'attr'); ?>" data-save-error="<?= esc(lang('backend/projects.messages.saveError'), 'attr'); ?>" data-save-notice="<?= esc(lang('backend/projects.messages.saveNotice'), 'attr'); ?>">
        <div class="modal-dialog modal-dialog-centered transfer-export-dialog">
            <div class="modal-content shadow">
                <?php if ($projectAction === 'task'): ?><form novalidate id="getImages-projects-task"></form><?php endif; ?>
                <form novalidate method="post" data-project-action-form>
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title" id="projects-add-<?= $projectAction; ?>-title"><?= ui_text('backend/projects.actions.' . ($projectAction === 'task' ? 'addTask' : 'addNote'), [], false); ?></h2>
                            <p class="transfer-intro mb-0" data-project-action-feedback role="status"><?= ui_text(($draftMode ?? false) ? 'backend/projects.draft.notice' : 'backend/projects.messages.saveNotice', [], false); ?></p>
                        </div>
                        <button type="button" class="btn app-btn-danger btn-sm transfer-modal-close" data-bs-dismiss="modal">
                            <i class="fa-solid fa-xmark me-2" aria-hidden="true"></i><?= ui_text('backend/projects.buttons.close', [], false); ?>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="uuid" value="">
                        <input type="hidden" name="project_uuid" value="<?= esc($project->uuid ?? '', 'attr'); ?>">
                        <?php if ($projectAction !== 'task'): ?>
                        <div class="mb-3">
                            <div class="form-label"><?= ui_text('backend/projects.labels.name', [], false); ?></div>
                            <p id="projects-<?= $projectAction; ?>-project" class="fw-bold text-break mb-0" data-project-action-name><?= esc($project->name ?? ''); ?></p>
                        </div>
                        <?php endif; ?>
                        <?php if ($projectAction === 'task'): ?>
                            <?= view(\Modules\Backend\Tasks\Config\Views::FORM_FIELDS_PARTIAL, ['fieldPrefix' => 'projects-task', 'taskImagesPartial'=>\Modules\Backend\Template\Config\Views::TASK_MODAL_IMAGES_PARTIAL, 'taskImagesModule'=>'projects', 'taskDocumentsPartial'=>'Modules\Backend\Projects\Views\partials\common\taskModalDocumentsPartial', 'task' => null, 'taskOwnerName' => $project->name ?? '', 'currentAdmin' => $currentAdmin ?? null], ['saveData' => false]); ?>
                        <?php else: ?>
                            <?= view(\Modules\Backend\Notes\Config\Views::FORM_FIELDS_PARTIAL, ['fieldPrefix' => 'projects-note', 'note' => null], ['saveData' => false]); ?>
                        <?php endif; ?>
                        <?php if ($projectAction !== 'task'): ?><div class="app-text-danger fw-bold small" data-work-form-errors role="status"></div><?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm app-btn-secondary" data-modal-reset><i class="fa-solid fa-arrow-rotate-left me-1" aria-hidden="true"></i><?= ui_text('backend/projects.buttons.resetData', [], false); ?></button>
                        <button type="submit" class="btn btn-sm app-btn-success"><i class="fa-solid fa-floppy-disk me-1" aria-hidden="true"></i><span data-project-action-submit-label><?= ui_text(($draftMode ?? false) ? 'backend/projects.draft.addButton' : 'backend/projects.buttons.sendData', [], false); ?></span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php if (in_array($action??'', ['add','edit','show'],true)): ?>
<div class="modal fade manager-work-modal" id="projects-task-detail-modal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-labelledby="projects-task-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header border-bottom-0 d-flex align-items-start justify-content-between gap-2">
            <h2 class="modal-title fs-5" id="projects-task-detail-title"><?= ui_text('backend/tasks.actions.show',[],false); ?></h2>
            <button type="button" class="btn btn-sm app-btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark me-1" aria-hidden="true"></i><?= ui_text('backend/global.buttons.close',[],false); ?></button>
        </div>
        <div class="modal-body" data-project-detail-body></div>
        <div hidden data-project-detail-cache></div>
    </div></div>
</div>
<?php endif; ?>
