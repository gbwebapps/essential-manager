<div class="card-body p-0">
	<form id="new-group" data-unsaved-check>

		<div class="row mb-3">
			<div class="col-12 col-lg-4 mb-2 mb-lg-0">
				<label for="name" class="pb-1 required-field"><i class="fa-solid fa-circle-arrow-down"></i><?= ui_text('backend/groups.labels.groupName', [], false); ?></label>
				<input <?= ui_binding('backend/groups.placeholders.groupName', 'placeholder', [], true); ?> type="text" name="name" id="name" class="form-control" placeholder="<?= esc(lang('backend/groups.placeholders.groupName'), 'attr'); ?>" aria-required="true">
				<div class="error_name app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
			</div>
			<div class="col-12 col-lg-8">
				<label for="description" class="pb-1 required-field"><i class="fa-solid fa-circle-arrow-down"></i><?= ui_text('backend/groups.labels.groupDescription', [], false); ?></label>
				<input <?= ui_binding('backend/groups.placeholders.groupDescription', 'placeholder', [], true); ?> type="text" name="description" id="description" class="form-control" placeholder="<?= esc(lang('backend/groups.placeholders.groupDescription'), 'attr'); ?>" aria-required="true">
				<div class="error_description app-text-danger fw-bold small pt-1" aria-live="polite">&nbsp;</div>
			</div>
		</div>

		<?php if(count($permissions)): ?>
			<?php foreach($permissions as $key => $permission): ?>

			    <?php $permissionCollapseId = 'add-group-permissions-' . $key; ?>
			    <div class="row mb-2 g-0 app-bg-surface permission-section-title py-2 ps-2 pe-2 border rounded-2 align-items-center">
			        <div class="col-6 text-start">
			            <h5 class="mb-0">
			                <?= $permission['icon']; ?>
			                <button type="button" class="collapsed p-0 border-0 bg-transparent text-reset" style="font:inherit;" id="<?= esc($permissionCollapseId . '-heading', 'attr'); ?>" data-bs-toggle="collapse" data-bs-target="#<?= esc($permissionCollapseId, 'attr'); ?>" aria-expanded="false" aria-controls="<?= esc($permissionCollapseId, 'attr'); ?>">
			                    <?= ui_value(ucfirst($permission['title'])); ?>
			                </button>
			            </h5>
			        </div>
			        <div class="col-6 text-end">
			            <a href="#" class="select-all" data-controller="<?= esc($permission['controller'], 'attr'); ?>">
			                <i class="fa-solid fa-square-check"></i>
			                <?= ui_text('backend/global.links.selectAll', [], false); ?>
			            </a>
			        </div>
			    </div>

			    <?php $paddingClass = ($key === array_key_last($permissions)) ? '' : 'pb-3'; ?>

			    <div class="collapse" id="<?= esc($permissionCollapseId, 'attr'); ?>" role="region" aria-labelledby="<?= esc($permissionCollapseId . '-heading', 'attr'); ?>">
			    <div class="<?= esc($paddingClass, 'attr'); ?>">
			    <div class="row">

			        <div class="col-12">
			            <div class="row">

			                <?php foreach($permission['perms'] as $k => $v): ?>

			                    <div class="col-12 col-lg-3 text-center py-1">
			                        <ul class="list-group list-group-flush border rounded-2">
			                            <li class="list-group-item">
			                                <label for="<?= esc($k, 'attr'); ?>">
			                                    <i class="fa-solid fa-circle-arrow-down"></i><?= ui_value($v); ?>
			                                </label>
			                            </li>
			                            <li class="list-group-item">
			                                <div class="form-check form-switch d-inline-block">
			                                    <input type="checkbox" class="form-check-input <?= esc($permission['controller'], 'attr'); ?>" name="permissions[]" value="<?= esc($k, 'attr'); ?>" id="<?= esc($k, 'attr'); ?>">
			                                </div>
			                            </li>
			                        </ul>
			                    </div>

			                <?php endforeach; ?>

			            </div>
			        </div>
			    </div>
			    </div>
			    </div>

			<?php endforeach; ?>

			<div class="error_permissions app-text-danger text-center small fw-bold pb-2">&nbsp;</div>

		<?php else: ?>
		    <div class="text-center fw-bold pb-3">
		        <?= ui_text('backend/admins.messages.noPermissionsFound', [], false); ?>
		    </div>
		<?php endif; ?>

		<div class="row">
            <div class="col-12">
            	<div class="d-flex flex-column flex-md-row justify-content-center gap-2">
                    <button <?= ui_binding('backend/groups.messages.areYouSureToResetData', 'data-message', [], true); ?> type="button" class="btn app-btn-warning btn-sm btn-reset-group" data-message="<?= esc(lang('backend/groups.messages.areYouSureToResetData'), 'attr'); ?>">
                	    <i class="fa-solid fa-refresh me-1"></i><?= ui_text('backend/groups.buttons.resetData', [], false); ?>
                	</button>
                    <button type="submit" class="btn app-btn-success btn-sm">
                        <i class="fa-solid fa-floppy-disk me-1"></i><?= ui_text('backend/groups.buttons.sendData', [], false); ?>
                    </button>
            	</div>
            </div>
        </div>

	</form>

</div>
