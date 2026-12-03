<?php declare(strict_types = 1);

namespace Modules\Backend\Studio\Libraries;

use App\Interfaces\DocumentsOwnerInterface;
use CodeIgniter\Database\BaseConnection;
use Modules\Backend\Tasks\Libraries\TaskImageAccess;

/** Il componente risolve sempre il task Studio dal database, mai dal contesto ricevuto. */
class StudioDocumentsOwner implements DocumentsOwnerInterface
{
    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object
    {
        return $db->query('select uuid, is_studio, deleted_at, archived_at from tasks where uuid=? and is_studio=1' . ($lock ? ' for update' : ''), [$uuid])->getRow();
    }

    public function allows(?object $admin, object $record, string $action): bool
    {
        if ((int) $record->is_studio !== 1): return false; endif;
        return match ($action) {
            'read' => TaskImageAccess::canRead($admin, $record),
            'upload', 'delete' => TaskImageAccess::canEdit($admin, $record),
            default => false,
        };
    }
}
