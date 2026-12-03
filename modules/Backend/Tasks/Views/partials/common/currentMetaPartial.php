<?php
    $creation = trim((string) ($taskMetaRecord->created_at ?? ''));
    $notes = (int) ($taskMetaRecord->note_count ?? 0);
    $showDate = ($showCreationDate ?? true) && $creation !== '';
    $showNotes = ($showTaskNotes ?? \App\Libraries\Backend\AuthorizationClass::allows($currentAdmin ?? null, 'notes_show')) && $notes > 0;
?>
<?php if ($showDate || $showNotes): ?>
<div class="task-current-meta">
    <?php if ($showDate): ?><time datetime="<?= esc(str_replace(' ', 'T', $creation), 'attr'); ?>"><i class="fa-regular fa-clock me-1" aria-hidden="true"></i><?= ui_date($creation, 'd MMM · HH:mm'); ?></time><?php endif; ?>
    <?php if ($showNotes): ?><span><i class="fa-regular fa-note-sticky me-1" aria-hidden="true"></i> <span class="badge task-current-note-count"><?= $notes; ?></span></span><?php endif; ?>
</div>
<?php endif; ?>
