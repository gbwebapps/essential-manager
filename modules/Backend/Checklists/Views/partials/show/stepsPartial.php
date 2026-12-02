<section data-checklist-steps-panel data-context="show">
    <div class="card-header rounded-0 d-flex justify-content-between align-items-center" style="border-top: var(--bs-card-border-width) solid var(--bs-card-border-color);">
        <h2 class="card-title mb-0"><?= ui_text('backend/checklists.labels.steps', [], false); ?></h2>
        <button type="button" class="btn btn-sm app-btn-secondary" data-checklist-steps-reload><i class="fa-solid fa-arrows-rotate me-1" aria-hidden="true"></i><?= ui_text('backend/checklists.buttons.reload', [], false); ?></button>
    </div>
    <div class="card-body">
    <ol class="mb-0 ps-4">
        <?php foreach ($checklist->steps as $step): ?><li class="py-1 text-break"><?= esc($step->title); ?></li><?php endforeach; ?>
    </ol>
    </div>
</section>
