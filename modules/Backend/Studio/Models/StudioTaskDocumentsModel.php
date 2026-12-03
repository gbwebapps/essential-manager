<?php declare(strict_types = 1);

namespace Modules\Backend\Studio\Models;

/** Il form Studio condivide il salvataggio atomico, mantenendo il proprio archivio documenti. */
class StudioTaskDocumentsModel extends \Modules\Backend\Tasks\Models\TaskDocumentsModel
{
    protected string $documentEntity = 'studio_tasks';
}
