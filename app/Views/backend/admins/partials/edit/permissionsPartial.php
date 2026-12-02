<div class="card-body<?= count($permissions) ? ' pb-0' : ''; ?>">
    <?php if(count($permissions)): ?>
        <?php foreach($permissions as $key => $permission): ?>

            <?php $permissionCollapseId = 'edit-admin-' . $admin->uuid . '-permissions-' . $key; ?>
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

                                    <?php 
                                        /* Verifichiamo se il permesso è incluso al GRUPPO di appartenenza dell'utente */
                                        $isGroupActive = in_array($k, $group_perms);

                                        /* Verifichiamo se esiste un'eccezione attiva salvata sul database per questo utente */
                                        $hasException = array_key_exists($k, $admin_exceptions);
                                        
                                        /* L'interruttore finale è attivo se l'eccezione dice 1, OPPURE se non c'è eccezione ma il GRUPPO lo ha attivo */
                                        $isAdminActive = $hasException ? ($admin_exceptions[$k] === 1) : $isGroupActive;
                                        $isChecked = $isAdminActive ? 'checked' : ''; 
                                        $permissionStateClass = $isAdminActive ? 'app-text-success' : 'app-text-danger';
                                    ?>

                                    <div class="col-12 col-lg-3 text-center py-1">
                                        <ul class="list-group list-group-flush border rounded-2">
                                            <li class="list-group-item" style="min-height: 75px;">
                                                <label for="exc_<?= esc($k, 'attr'); ?>" class="fw-bold <?= esc($permissionStateClass, 'attr'); ?> d-block mb-1">
                                                    <i class="fa-solid fa-circle-arrow-down"></i><?= ui_value($v); ?>
                                                </label>
                                                
                                                <?php if ($isGroupActive): ?>
                                                    <span class="badge app-bg-inverse app-text-inverse border app-border-success-subtle fs-8"><?= ui_text('backend/admins.labels.assignedToGroup', [], false); ?></span>
                                                <?php else: ?>
                                                    <span class="badge app-bg-surface app-text border fs-8"><?= ui_text('backend/admins.labels.notAssignedToGroup', [], false); ?></span>
                                                <?php endif; ?>
                                            </li>
                                            <li class="list-group-item">
                                                <div class="form-check form-switch d-inline-block">
                                                    <input type="checkbox" class="form-check-input btn-trigger-admin-perm-switch <?= esc($permission['controller'], 'attr'); ?>" name="permissions[]" value="<?= esc($k, 'attr'); ?>" id="exc_<?= esc($k, 'attr'); ?>" <?= $isChecked; ?>>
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

    <div class="error_permissions app-text-danger text-center small fw-bold mb-1">&nbsp;</div>

    <?php else: ?>
        <div class="text-center fw-bold">
            <?= ui_text('backend/admins.messages.noPermissionsFound', [], false); ?>
        </div>
    <?php endif; ?>

</div>
