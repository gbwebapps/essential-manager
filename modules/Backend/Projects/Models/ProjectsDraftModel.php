<?php declare(strict_types = 1);

namespace Modules\Backend\Projects\Models;

use Modules\Backend\Tasks\Models\OwnerDraftPersistence;

/** Salva il proprietario e le operazioni sui dati collegati nella stessa transazione. */
class ProjectsDraftModel extends ProjectsModel
{
    use OwnerDraftPersistence;

    /**
     * Blocca il contesto rispettando le relazioni specifiche del modulo.
     * @param array $posts Campi già validati dal model del proprietario.
     * @return void Solleva un errore se il contesto non è più modificabile.
     */
    protected function lockDraftOwner(array $posts): void
    {
        $project = $this->db->query('select uuid,deleted_at from projects where uuid=? for update', [$posts['uuid']])->getRow();
        if ( ! $project): throw new \DomainException(lang('backend/projects.messages.notFound')); endif;
        if ($project->deleted_at !== null): throw new \DomainException(lang('backend/projects.messages.cannotModifyDeleted')); endif;
        // Origine e cicli restano controllati da ProjectsModel::edit, nella stessa transazione.
    }
}
