<?php declare(strict_types = 1);

namespace Modules\Backend\Projects\Models;

use Modules\Backend\Template\Models\OwnerTaskImagePersistence;
use Modules\Backend\Template\Libraries\ImageTransaction;

/** Integra le immagini native nella transazione di proprietario, task e note. */
class ProjectsImagesModel extends ProjectsDraftModel
{
    use OwnerTaskImagePersistence;

    /** @param array $posts UUID validato nuovamente dal model padre. @return array Cancellazione SQL e pulizia dei file soltanto dopo commit. */
    public function hardDelete(array $posts): array
    {
        return (new ImageTransaction($this->db))->delete('projects', fn (): array => parent::hardDelete($posts));
    }
}
