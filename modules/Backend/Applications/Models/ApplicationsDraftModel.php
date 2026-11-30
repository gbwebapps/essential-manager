<?php declare(strict_types = 1);

namespace Modules\Backend\Applications\Models;

use Modules\Backend\Tasks\Models\OwnerDraftPersistence;

/** Salva il proprietario e le operazioni sui dati collegati nella stessa transazione. */
class ApplicationsDraftModel extends ApplicationsModel
{
    use OwnerDraftPersistence;

    /**
     * Blocca il contesto rispettando le relazioni specifiche del modulo.
     * @param array $posts Campi già validati dal model del proprietario.
     * @return void Solleva un errore se il contesto non è più modificabile.
     */
    protected function lockDraftOwner(array $posts): void
    {
        // Come nei task: progetti in ordine stabile, poi applicazione, poi i dati figli.
        $before = $this->db->query('select project_uuid from applications where uuid=?', [$posts['uuid']])->getRow();
        if ( ! $before): throw new \DomainException(lang('backend/applications.messages.notFound')); endif;
        $projects = array_unique([$before->project_uuid, $posts['project_uuid']]);
        sort($projects);
        foreach ($projects as $project):
            if ( ! $this->db->query('select uuid from projects where uuid=? and deleted_at is null for update', [$project])->getRow()):
                throw new \DomainException(lang('backend/applications.messages.invalidParent'));
            endif;
        endforeach;
        $locked = $this->db->query('select project_uuid,deleted_at from applications where uuid=? for update', [$posts['uuid']])->getRow();
        if ( ! $locked || $locked->deleted_at !== null || $locked->project_uuid !== $before->project_uuid):
            throw new \DomainException(lang('backend/applications.messages.relatedChanged'));
        endif;
    }
}
