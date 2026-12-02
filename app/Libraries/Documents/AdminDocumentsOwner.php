<?php declare(strict_types = 1);

namespace App\Libraries\Documents;

use App\Interfaces\DocumentsOwnerInterface;
use CodeIgniter\Database\BaseConnection;

class AdminDocumentsOwner implements DocumentsOwnerInterface
{
    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object
    {
        return $db->query('select uuid, superadmin, deleted_at from admins where uuid = ?' . ($lock ? ' for update' : ''), [$uuid])->getRow();
    }

    public function allows(?object $admin, object $record, string $action): bool
    {
        if ($admin === null || ! in_array($action, ['read', 'upload', 'delete'], true)):
            return false;
        endif;
        if ($record->deleted_at !== null && $action !== 'read'):
            return false;
        endif;
        return (int) ($admin->superadmin ?? 0) === 1
            || hash_equals((string) ($admin->uuid ?? ''), (string) $record->uuid);
    }
}
