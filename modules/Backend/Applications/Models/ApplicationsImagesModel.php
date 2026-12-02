<?php declare(strict_types = 1);

namespace Modules\Backend\Applications\Models;

use Modules\Backend\Template\Models\OwnerTaskImagePersistence;
use Modules\Backend\Template\Libraries\ImageTransaction;

/** Integra le immagini native nella transazione di proprietario, task e note. */
class ApplicationsImagesModel extends ApplicationsDraftModel
{
    use OwnerTaskImagePersistence;

    /** @param array $posts UUID validato nuovamente dal model padre. @return array Cancellazione SQL e pulizia dei file soltanto dopo commit. */
    public function hardDelete(array $posts): array
    {
        return (new ImageTransaction($this->db))->delete('applications', fn (): array => parent::hardDelete($posts));
    }
}
