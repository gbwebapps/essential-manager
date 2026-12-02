<?php
    $documentEntity = $documentEntity ?? $entity ?? '';
    $documentUuid = $documentUuid ?? $uuid ?? '';
    $standaloneDocuments = $standaloneDocuments ?? false;
    $documentFirstPanel = $documentFirstPanel ?? false;
    $canUploadDocuments = $canUploadDocuments ?? false;
    $canDeleteDocuments = $canDeleteDocuments ?? false;
    $listOnlyDocuments = $listOnlyDocuments ?? false;
    if ($listOnlyDocuments):
        $canUploadDocuments = false;
        $canDeleteDocuments = false;
    endif;
    $limits = (new \App\Libraries\Documents\DocumentValidator())->limits();
?>
<style>
    [data-documents-pending] {
        padding-bottom: 0;
        transition: padding-bottom .28s ease-in-out;
    }
    [data-documents-pending]:has([data-document-pending-row]:not([data-document-removing])) {
        padding-bottom: .5rem;
    }
    @media (prefers-reduced-motion: reduce) {
        [data-documents-pending] { transition: none; }
    }
</style>
<section data-documents data-entity="<?= esc($documentEntity, 'attr'); ?>" data-uuid="<?= esc($documentUuid, 'attr'); ?>" data-max-size="<?= (int) $limits['size'] * 1024; ?>" data-max-files="<?= (int) $limits['count']; ?>" data-extensions="<?= esc(implode('|', $limits['extensions']), 'attr'); ?>"
    data-type-error="<?= esc(lang('backend/components/documents.errors.type'), 'attr'); ?>" data-size-error="<?= esc(lang('backend/components/documents.errors.size', [$limits['size']]), 'attr'); ?>" data-count-error="<?= esc(lang('backend/components/documents.    s.count', [$limits['count']]), 'attr'); ?>"
    data-confirm-delete="<?= esc(lang('backend/components/documents.messages.confirmDelete'), 'attr'); ?>" data-remove-label="<?= esc(lang('backend/components/documents.buttons.remove'), 'attr'); ?>" data-operation-error="<?= esc(lang('backend/components/documents.errors.operation'), 'attr'); ?>"
    <?= ui_binding('backend/components/documents.errors.type', 'data-type-error'); ?> data-i18n-data-size-error="<?= esc(json_encode(['variants'=>array_combine(config('App')->supportedLocales, array_map(static fn ($locale) => lang('backend/components/documents.errors.size', [$limits['size']], $locale), config('App')->supportedLocales))], JSON_THROW_ON_ERROR), 'attr'); ?>" data-i18n-data-count-error="<?= esc(json_encode(['variants'=>array_combine(config('App')->supportedLocales, array_map(static fn ($locale) => lang('backend/components/documents.errors.count', [$limits['count']], $locale), config('App')->supportedLocales))], JSON_THROW_ON_ERROR), 'attr'); ?>" <?= ui_binding('backend/components/documents.messages.confirmDelete', 'data-confirm-delete'); ?> <?= ui_binding('backend/components/documents.buttons.remove', 'data-remove-label'); ?> <?= ui_binding('backend/components/documents.errors.operation', 'data-operation-error'); ?>>
    <?php if ($standaloneDocuments && $canUploadDocuments): ?><form data-documents-save data-unsaved-check><?php endif; ?>
    <div class="card-header<?= $documentFirstPanel ? '' : ' rounded-0'; ?> d-flex flex-wrap justify-content-between align-items-center gap-2"<?php if (! $documentFirstPanel): ?> style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);"<?php endif; ?>>
        <h2 class="card-title mb-0"><?= ui_text('backend/components/documents.title'); ?></h2>
        <div class="d-flex flex-wrap gap-1">
            <?php if ($canUploadDocuments): ?>
                <input type="file" name="documents[]" data-documents-input class="visually-hidden" tabindex="-1" multiple accept="<?= esc(implode(',', array_map(static fn ($extension) => '.' . $extension, $limits['extensions'])), 'attr'); ?>" <?= ui_binding('backend/components/documents.buttons.select', 'aria-label'); ?> aria-label="<?= esc(lang('backend/components/documents.buttons.select'), 'attr'); ?>">
                <button type="button" class="btn btn-sm app-btn-secondary" data-documents-select><i class="fa-solid fa-arrow-pointer me-1" aria-hidden="true"></i><?= ui_text('backend/components/documents.buttons.select'); ?></button>
                <?php if ($standaloneDocuments): ?>
                    <button type="submit" class="btn btn-sm app-btn-success"><i class="fa-solid fa-upload me-1" aria-hidden="true"></i><?= ui_text('backend/components/documents.buttons.save'); ?></button>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($documentUuid !== '' && ! $listOnlyDocuments): ?>
                <button type="button" class="btn btn-sm app-btn-secondary" data-documents-reload><?= view('components/panelReloadIcon', []); ?><?= ui_text('backend/components/documents.buttons.reload'); ?></button>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($canUploadDocuments): ?>
        <div class="card-body pb-0">
            <button type="button" data-documents-drop class="app-bg-surface app-text-muted d-flex w-100 align-items-center justify-content-center rounded p-3" style="min-height:4.5rem;border:2px dashed var(--app-border);"><i class="fa-solid fa-cloud-arrow-up me-2" aria-hidden="true"></i><?= ui_text('backend/components/documents.labels.drop'); ?></button>
            <div class="error_documents app-text-danger small mt-1 fw-bold" data-documents-error aria-live="polite" style="min-height:1rem;line-height:1rem;"></div>
            <div data-documents-pending></div>
        </div>
    <?php endif; ?>
    <?php if ($standaloneDocuments && $canUploadDocuments): ?></form><?php endif; ?>
    <?php if ($documentUuid !== ''): ?>
        <div class="card-body<?= $canUploadDocuments ? ' pt-0' : ''; ?>" data-documents-list>
            <?= view('backend/components/documents/listPartial', ['documents'=>$documents ?? [], 'documentEntity'=>$documentEntity, 'documentUuid'=>$documentUuid, 'canDeleteDocuments'=>$canDeleteDocuments, 'listOnlyDocuments'=>$listOnlyDocuments, 'documentDownloadUrl'=>$documentDownloadUrl ?? null], ['saveData'=>false]); ?>
        </div>
    <?php endif; ?>
</section>
