<?php declare(strict_types = 1);

namespace Modules\Backend\Applications\Libraries;

use App\Interfaces\DocumentsOwnerInterface;
use App\Libraries\Backend\AuthorizationClass;
use CodeIgniter\Database\BaseConnection;

/** Contesto applicazione/progetto letto dal server, con lock nello stesso ordine dei task. */
class ApplicationDocumentsOwner implements DocumentsOwnerInterface
{
    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object
    {
        $record = $db->query('select a.uuid,a.project_uuid,a.deleted_at,p.deleted_at project_deleted_at from applications a join projects p on p.uuid=a.project_uuid where a.uuid=?', [$uuid])->getRow();
        if ($record === null || ! $lock): return $record; endif;
        $project = $db->query('select uuid,deleted_at from projects where uuid=? for update', [$record->project_uuid])->getRow();
        if ($project === null): return null; endif;
        $current = $db->query('select uuid,project_uuid,deleted_at from applications where uuid=? for update', [$uuid])->getRow();
        if ($current === null || $current->project_uuid !== $record->project_uuid): return null; endif;
        $current->project_deleted_at = $project->deleted_at;
        return $current;
    }

    public function allows(?object $admin, object $record, string $action): bool
    {
        return match ($action) {
            'read' => AuthorizationClass::allows($admin, 'applications_show') || AuthorizationClass::allows($admin, 'applications_edit'),
            'upload', 'delete' => $record->deleted_at === null && $record->project_deleted_at === null && AuthorizationClass::allows($admin, 'applications_edit'),
            default => false,
        };
    }
}
