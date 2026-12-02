<?php $coverUrl = \Modules\Backend\Template\Libraries\ListImages::url($imageRecord, $imageEntity ?? 'tasks'); ?>
<span class="task-cover-box" data-task-cover aria-hidden="true">
    <span class="d-block w-100 h-100" data-task-cover-content>
        <?php if ($coverUrl !== null): ?>
            <img class="img-polaroid task-cover-image" src="<?= esc($coverUrl, 'attr'); ?>" alt="" width="56" height="56" loading="lazy" decoding="async">
        <?php else: ?>
            <span class="task-cover-placeholder"><span class="fa-stack fa-2x"><i class="fa-solid fa-camera fa-stack-1x"></i><i class="fa-solid fa-slash fa-stack-1x"></i></span></span>
        <?php endif; ?>
    </span>
    <template data-task-cover-empty><span class="task-cover-placeholder"><span class="fa-stack fa-2x"><i class="fa-solid fa-camera fa-stack-1x"></i><i class="fa-solid fa-slash fa-stack-1x"></i></span></span></template>
</span>
