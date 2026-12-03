<?php declare(strict_types = 1);

namespace Modules\Backend\Projects\Libraries;

use App\Interfaces\DocumentsOwnerInterface;
use App\Libraries\Backend\AuthorizationClass;
use CodeIgniter\Database\BaseConnection;

/** Il componente usa identità e stato del progetto letti dal server. */
class ProjectDocumentsOwner implements DocumentsOwnerInterface
{
    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object
    {
        return $db->query('select uuid,deleted_at from projects where uuid=?' . ($lock ? ' for update' : ''), [$uuid])->getRow();
    }

    public function allows(?object $admin, object $record, string $action): bool
    {
        return match ($action) {
            'read' => AuthorizationClass::allows($admin, 'projects_show') || AuthorizationClass::allows($admin, 'projects_edit'),
            'upload', 'delete' => $record->deleted_at === null && AuthorizationClass::allows($admin, 'projects_edit'),
            default => false,
        };
    }
}
