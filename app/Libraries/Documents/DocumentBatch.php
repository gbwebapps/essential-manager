<?php declare(strict_types = 1);

namespace App\Libraries\Documents;

use CodeIgniter\Database\BaseConnection;

/** Usa la transazione SQL del proprietario. commit/rollback completano esclusivamente il filesystem. */
class DocumentBatch
{
    private array $added = [];
    private array $removed = [];

    public function __construct(private BaseConnection $db, private ?DocumentUpload $storage = null)
    {
        $this->storage ??= new DocumentUpload();
    }

    public function add(string $entity, string $uuid, array $files): void
    {
        DocumentUpload::checkContext($entity, $uuid);
        foreach ((new DocumentValidator())->validate($files) as $document):
            $row = $this->storage->store($entity, $uuid, $document);
            $this->added[] = [$entity, $uuid, $row['filename']];
            if (! $this->db->table('documents')->insert($row + ['entity'=>$entity, 'entity_uuid'=>strtolower($uuid), 'created_at'=>date('Y-m-d H:i:s')])):
                throw new \RuntimeException('Document insertion failed.');
            endif;
        endforeach;
    }

    /** ID e filename provengono esclusivamente dai record del proprietario, mai dal client. */
    public function remove(string $entity, string $uuid, ?int $id = null): void
    {
        DocumentUpload::checkContext($entity, $uuid);
        $class = config(\Config\Backend\Documents::class)->owners[$entity] ?? null;
        if (! is_string($class) || ! is_subclass_of($class, \App\Interfaces\DocumentsOwnerInterface::class) || (new $class())->find($this->db, strtolower($uuid), true) === null):
            throw new \DomainException('Document owner not found.');
        endif;
        $builder = $this->db->table('documents')->where('entity', $entity)->where('entity_uuid', strtolower($uuid));
        if ($id !== null): $builder->where('id', $id); endif;
        $rows = $builder->get()->getResultArray();
        if ($id !== null && $rows === []): throw new \DomainException('Document not found.'); endif;
        foreach ($rows as $row):
            $this->storage->path($entity, $uuid, $row['filename']);
            if (! $this->db->table('documents')->where('id', $row['id'])->where('entity', $entity)->where('entity_uuid', strtolower($uuid))->delete() || $this->db->affectedRows() !== 1):
                throw new \RuntimeException('Document deletion failed.');
            endif;
            $this->removed[] = [$entity, $uuid, $row['filename']];
        endforeach;
    }

    public function rollback(): void
    {
        foreach ($this->added as [$entity, $uuid, $filename]):
            try { $this->storage->remove($entity, $uuid, $filename); }
            catch (\Throwable $error) { log_message('error', 'Document rollback cleanup failed: ' . $error->getMessage()); }
        endforeach;
        $this->added = $this->removed = [];
    }

    /** Chiamare solo dopo il commit SQL riuscito del proprietario. */
    public function commit(): bool
    {
        $this->added = [];
        $cleaned = true;
        foreach ($this->removed as [$entity, $uuid, $filename]):
            try { $this->storage->remove($entity, $uuid, $filename); }
            catch (\Throwable $error) { $cleaned = false; log_message('error', 'Document cleanup failed: ' . $entity . '/' . $uuid . '/' . $filename . ': ' . $error->getMessage()); }
        endforeach;
        $this->removed = [];
        return $cleaned;
    }
}
