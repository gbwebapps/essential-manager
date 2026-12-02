<?php
$standalone = $standalone ?? false;
$imageEntity = $imageEntity ?? 'tasks';
$imageOwner = $imageOwner ?? $task ?? null;
$entityImages = $entityImages ?? $taskImages ?? [];
$writable = ! $editing || ($imageEntity === 'tasks'
    ? \Modules\Backend\Tasks\Libraries\TaskImageAccess::canEdit($currentAdmin, $imageOwner)
    : \Modules\Backend\Template\Libraries\OwnerImageAccess::canEdit($currentAdmin, $imageEntity, $imageOwner));
$imageInstance = $imageInstance ?? '';
$imageSuffix = $imageInstance === '' ? '' : '-' . $imageInstance;
$canUpload = $writable;
$imageContext = $canUpload ? 'edit' : 'show';
?>
<?= view(\Modules\Backend\Template\Config\Views::IMAGE_LAYOUT_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
<style>
    @media (max-width: 575.98px) {
        [data-task-upload-preview] > .card-header > .row { row-gap: .5rem; }
        [data-task-upload-preview] > .card-header > .row > .col-6 { width: 100%; }
    }
    [data-task-upload-preview][data-images-standalone="true"] > .card-header { border-radius: 0 !important; border-top-width: var(--bs-card-border-width) !important; border-top-style: solid !important; }
</style>
<div data-task-upload-preview data-images-standalone="<?= $standalone ? 'true' : 'false'; ?>" id="uploadPreview<?= esc($imageSuffix, 'attr'); ?>"<?= ! $canUpload ? ' hidden' : ''; ?>>
    <?= view('backend/components/uploadPreview/uploadPreviewView', ['saveImages'=>$standalone, 'uuid'=>$imageOwner->uuid ?? '', 'entity'=>$imageEntity, 'context'=>'edit', 'imageInstance'=>$imageInstance], ['saveData'=>false]); ?>
</div>
<?php if ($editing): ?>
<div class="card-header rounded-0 d-flex justify-content-between align-items-center" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
    <h2 class="card-title text-start mb-0"><?= ui_text('backend/components/galleryOne.title', [], false); ?></h2>
    <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="uuid" value="<?= esc($imageOwner->uuid, 'attr'); ?>">
    <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="entity" value="<?= esc($imageEntity, 'attr'); ?>">
    <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="context" value="<?= esc($imageContext, 'attr'); ?>">
    <button form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="submit" class="btn btn-sm app-btn-secondary">
        <?= view('components/panelReloadIcon', []); ?><?= ui_text('backend/components/galleryOne.buttons.reload', [], false); ?>
    </button>
</div>
<div id="galleryOne<?= esc($imageSuffix, 'attr'); ?>" data-manager-gallery>
    <?= view('backend/components/galleryOne/galleryOneView', ['images'=>$entityImages,'uuid'=>$imageOwner->uuid,'entity'=>$imageEntity,'context'=>$imageContext, 'imageInstance'=>$imageInstance], ['saveData'=>false]); ?>
</div>
<?php endif; ?>
