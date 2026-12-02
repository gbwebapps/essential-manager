<?php $listOnlyDocuments = $listOnlyDocuments ?? false; ?>
<?php if (empty($documents)): ?>
    <p class="mb-0 text-center fw-bold app-text-muted"><?= ui_text('backend/components/documents.labels.empty'); ?></p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th scope="col"><?= ui_text('backend/components/documents.labels.name'); ?></th>
                <th scope="col" class="text-nowrap"><?= ui_text('backend/components/documents.labels.size'); ?></th>
                <?php if (! $listOnlyDocuments): ?>
                <th scope="col" class="text-end"><?= ui_text('backend/components/documents.labels.actions'); ?></th>
                <?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($documents as $document): ?>
                <tr>
                    <td class="text-break"><i class="fa-solid <?= $document['mime_type'] === 'application/pdf' ? 'fa-file-pdf' : 'fa-file-word'; ?> fa-fw me-1" aria-hidden="true"></i><?= esc($document['original_name']); ?></td>
                    <td class="text-nowrap small"><?= esc(number_format((int) $document['size'] / 1024, 1)); ?> KB</td>
                    <?php if (! $listOnlyDocuments): ?>
                    <td class="text-end">
                        <div class="d-flex justify-content-end flex-wrap gap-1">
                            <a class="btn btn-sm app-btn-secondary" href="<?= esc(($documentDownloadUrl ?? base_url('backend/documents/download/' . $documentEntity . '/' . $documentUuid)) . '/' . $document['id'], 'attr'); ?>" download><i class="fa-solid fa-download me-1" aria-hidden="true"></i><?= ui_text('backend/components/documents.buttons.download'); ?></a>
                            <?php if (! empty($canDeleteDocuments)): ?>
                                <button type="button" class="btn btn-sm app-btn-danger" data-document-delete="<?= (int) $document['id']; ?>"><i class="fa-solid fa-trash me-1" aria-hidden="true"></i><?= ui_text('backend/components/documents.buttons.delete'); ?></button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
