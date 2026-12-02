<?php declare(strict_types = 1);

namespace App\Models\Backend\Components;

use App\Interfaces\DocumentsOwnerInterface;
use App\Libraries\Documents\DocumentBatch;
use App\Libraries\Documents\DocumentUpload;
use App\Models\Backend\BackendModel;

class DocumentsModel extends BackendModel
{
    public function authorize(string $entity, string $uuid, ?object $admin, string $action, bool $lock = false): object
    {
        DocumentUpload::checkContext($entity, $uuid);
        $class = config(\Config\Backend\Documents::class)->owners[$entity] ?? null;
        if (! is_string($class) || ! is_subclass_of($class, DocumentsOwnerInterface::class) || ! config(\Config\Backend\Features::class)->isEntityEnabled($entity)):
            throw new \DomainException('Document access denied.');
        endif;
        $adapter = new $class();
        $record = $adapter->find($this->db, strtolower($uuid), $lock);
        if ($record === null || ! $adapter->allows($admin, $record, $action)):
            throw new \DomainException('Document access denied.');
        endif;
        return $record;
    }

    public function forOwner(string $entity, string $uuid, ?object $admin): array
    {
        $this->authorize($entity, $uuid, $admin, 'read');
        return $this->db->table('documents')->where('entity', $entity)->where('entity_uuid', strtolower($uuid))->orderBy('id', 'desc')->get()->getResultArray();
    }

    /** Conteggio batch per gli elenchi già autorizzati dal modulo chiamante. */
    public function counts(string $entity, array $uuids): array
    {
        $counts = [];
        foreach (array_unique($uuids) as $uuid):
            DocumentUpload::checkContext($entity, $uuid); $counts[strtolower($uuid)] = 0;
        endforeach;
        if ($counts === []): return []; endif;
        foreach ($this->db->table('documents')->select('entity_uuid, count(*) as total')->where('entity', $entity)->whereIn('entity_uuid', array_keys($counts))->groupBy('entity_uuid')->get()->getResultArray() as $row):
            $counts[$row['entity_uuid']] = (int) $row['total'];
        endforeach;
        return $counts;
    }

    public function saveDocuments(string $entity, string $uuid, array $files, ?object $admin): void
    {
        $this->authorize($entity, $uuid, $admin, 'upload');
        $batch = new DocumentBatch($this->db);
        $this->db->transBegin();
        try {
            $this->authorize($entity, $uuid, $admin, 'upload', true);
            $batch->add($entity, $uuid, $files);
            if (! $this->db->transStatus() || ! $this->db->transCommit()): throw new \RuntimeException('Document transaction failed.'); endif;
        } catch (\Throwable $error) {
            $this->db->transRollback(); $batch->rollback(); throw $error;
        }
        $batch->commit();
    }

    public function deleteDocument(string $entity, string $uuid, int $id, ?object $admin): bool
    {
        $batch = new DocumentBatch($this->db);
        $this->db->transBegin();
        try {
            $this->authorize($entity, $uuid, $admin, 'delete', true);
            $batch->remove($entity, $uuid, $id);
            if (! $this->db->transStatus() || ! $this->db->transCommit()): throw new \RuntimeException('Document transaction failed.'); endif;
        } catch (\Throwable $error) {
            $this->db->transRollback(); $batch->rollback(); throw $error;
        }
        return $batch->commit();
    }

    public function downloadDocument(string $entity, string $uuid, int $id, ?object $admin): array
    {
        $this->authorize($entity, $uuid, $admin, 'read');
        $row = $this->db->table('documents')->where('id', $id)->where('entity', $entity)->where('entity_uuid', strtolower($uuid))->get()->getRowArray();
        if ($row === null): throw new \DomainException('Document not found.'); endif;
        $path = (new DocumentUpload())->path($entity, $uuid, $row['filename']);
        if (! is_file($path)): throw new \DomainException('Document not found.'); endif;
        return $row + ['path'=>$path];
    }
}
