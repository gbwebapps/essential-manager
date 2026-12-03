<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Libraries;

use App\Interfaces\DocumentsOwnerInterface;
use CodeIgniter\Database\BaseConnection;

/** Contesto e permessi derivano dal task e dal suo proprietario, compreso il progetto padre. */
class TaskDocumentsOwner implements DocumentsOwnerInterface
{
    private function record(BaseConnection $db, string $uuid): ?object
    {
        $task = $db->query('select t.uuid,t.is_studio,t.project_uuid,t.application_uuid,t.deleted_at,t.archived_at,
            coalesce(p.deleted_at,a.deleted_at,origin.deleted_at) owner_deleted_at,
            coalesce(p.uuid,origin.uuid) resolved_project_uuid,a.uuid resolved_application_uuid
            from tasks t left join projects p on p.uuid=t.project_uuid
            left join applications a on a.uuid=t.application_uuid left join projects origin on origin.uuid=a.project_uuid
            where t.uuid=? and t.is_studio=0', [$uuid])->getRow();
        if ($task === null || ($task->project_uuid === null) === ($task->application_uuid === null)
            || $task->resolved_project_uuid === null || ($task->application_uuid !== null && $task->resolved_application_uuid === null)):
            return null;
        endif;
        return $task;
    }

    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object
    {
        $task = $this->record($db, $uuid);
        if ($task === null || ! $lock): return $task; endif;
        // Anche la pulizia di un task cestinato mantiene l'ordine dei lock del suo proprietario.
        $project = $db->query('select uuid,deleted_at from projects where uuid=? for update', [$task->resolved_project_uuid])->getRow();
        if ($project === null): return null; endif;
        $app = null;
        if ($task->application_uuid !== null):
            $app = $db->query('select project_uuid,deleted_at from applications where uuid=? for update', [$task->application_uuid])->getRow();
            if ($app === null || $app->project_uuid !== $task->resolved_project_uuid): return null; endif;
        endif;
        $locked = $db->query('select uuid,is_studio,project_uuid,application_uuid,deleted_at,archived_at from tasks where uuid=? and is_studio=0 for update', [$uuid])->getRow();
        if ($locked === null || $locked->project_uuid !== $task->project_uuid || $locked->application_uuid !== $task->application_uuid): return null; endif;
        // Usa i valori correnti delle letture con lock, non lo snapshot MVCC della prima lettura.
        $locked->owner_deleted_at = $app->deleted_at ?? $project->deleted_at;
        return $locked;
    }

    public function allows(?object $admin, object $record, string $action): bool
    {
        if ((int) $record->is_studio !== 0): return false; endif;
        return match ($action) {
            'read' => TaskImageAccess::canRead($admin, $record),
            'upload', 'delete' => TaskImageAccess::canEdit($admin, $record),
            default => false,
        };
    }
}
