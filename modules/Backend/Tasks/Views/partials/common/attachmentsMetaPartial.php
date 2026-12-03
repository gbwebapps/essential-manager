<?php if ($showNotes ?? true): ?>
<span class="text-nowrap"><?= ui_text('backend/tasks.related.notes', [], false); ?> <span class="badge task-notes-count" data-note-count><?= (int) ($noteCount ?? 0); ?></span></span>
<?php endif; ?>
<span class="text-nowrap"><?= ui_text('backend/tasks.labels.images', [], false); ?> <span class="badge task-notes-count" data-image-count><?= (int) ($imageCount ?? 0); ?></span></span>
<?php if (isset($documentCount)): ?>
<span class="text-nowrap"><?= ui_text('backend/components/documents.title', [], false); ?> <span class="badge task-notes-count" data-document-count><?= (int) $documentCount; ?></span></span>
<?php endif; ?>
<?php if (! empty($createdAt)): ?>
<time data-task-created-at datetime="<?= esc($createdAt, 'attr'); ?>"><?= esc(date('d/m/Y H:i', strtotime($createdAt))); ?></time>
<?php endif; ?>
