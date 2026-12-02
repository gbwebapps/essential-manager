<?php
\Modules\Backend\Template\Libraries\OwnerImageAccess::checkEntity($ownerModule);
$imageInstance = $ownerModule . '-task';
$imageSuffix = '-' . $imageInstance;
?>
<?= view(\Modules\Backend\Template\Config\Views::IMAGE_LAYOUT_STYLE_PARTIAL, [], ['saveData'=>false]); ?>
<style>
    [data-owner-task-images] {
        --bs-card-border-width: var(--bs-border-width, 1px);
        --bs-card-border-color: var(--app-border);
        --bs-card-spacer-x: 1rem;
        --bs-card-spacer-y: 1rem;
    }
    [data-owner-task-images] .card-header {
        min-block-size: 3.25rem;
        padding: .625rem 1rem;
        border-bottom: 1px solid var(--app-border);
    }
    [data-owner-task-images] .card-body { padding: 1rem; }
    @media (max-width: 575.98px) {
        [data-owner-task-gallery] > .card-header { flex-wrap: wrap; gap: .5rem; }
        [data-owner-task-gallery] > .card-header > h2 { flex-basis: 100%; }
        [data-owner-task-gallery] > .card-header > button { margin-left: auto; }
    }
</style>
<div class="owner-task-images" data-owner-task-images>
    <div data-owner-task-upload data-task-upload-preview>
        <?= view('backend/components/uploadPreview/uploadPreviewView', ['saveImages'=>false,'uuid'=>'','entity'=>'tasks','context'=>'edit','imageInstance'=>$imageInstance], ['saveData'=>false]); ?>
    </div>
    <section data-owner-task-gallery hidden>
        <div class="card-header rounded-0 d-flex justify-content-between align-items-center" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
            <h2 class="card-title text-start mb-0"><?= ui_text('backend/components/galleryOne.title', [], false); ?></h2>
            <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="uuid" value="">
            <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="entity" value="tasks">
            <input form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="hidden" name="context" value="edit">
            <button form="getImages<?= esc($imageSuffix, 'attr'); ?>" type="submit" class="btn btn-sm app-btn-secondary">
                <?= view('components/panelReloadIcon', []); ?><?= ui_text('backend/components/galleryOne.buttons.reload', [], false); ?>
            </button>
        </div>
        <div id="galleryOne<?= esc($imageSuffix, 'attr'); ?>" data-manager-gallery>
            <?= view('backend/components/galleryOne/galleryOneView', ['images'=>[],'uuid'=>'','entity'=>'tasks','context'=>'edit','imageInstance'=>$imageInstance], ['saveData'=>false]); ?>
        </div>
    </section>
</div>
