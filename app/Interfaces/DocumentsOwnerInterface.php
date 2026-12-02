<?php declare(strict_types = 1);

namespace App\Interfaces;

use CodeIgniter\Database\BaseConnection;

/** Il proprietario è sempre risolto dal server e dalla stessa connessione della transazione. */
interface DocumentsOwnerInterface
{
    public function find(BaseConnection $db, string $uuid, bool $lock = false): ?object;
    public function allows(?object $admin, object $record, string $action): bool;
}
