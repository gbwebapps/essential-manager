<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Models;

use App\Libraries\Documents\DocumentBatch;
use App\Validation\Backend\DocumentsRules;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Aggiunge i documenti alla stessa transazione e compensazione dei file del task. */
class TaskDocumentsModel extends TaskImagesModel
{
    protected string $documentEntity = 'tasks';
    private array $pendingDocuments = [];

    public function withDocuments(array $files): self
    {
        $this->pendingDocuments = $files;
        return $this;
    }

    public function validateForm(array $posts, ?object $original = null): array
    {
        $checked = parent::validateForm($posts, $original);
        $errors = $checked['errors'] ?? [];
        $files = [];
        foreach ($this->pendingDocuments as $key => $file):
            if (! $file instanceof UploadedFile): $errors['documents'] = lang('backend/tasks.messages.invalidData');
            else: $files[$key] = $file; endif;
        endforeach;
        $validator = service('validation')->reset()->setRules(['documents'=>['rules'=>['permit_empty','checkDocuments']]]);
        $validator->run(['documents'=>$files]);
        $errors += DocumentsRules::formErrors($validator->getErrors());
        return $errors !== [] ? ['result'=>false,'errors'=>$errors,'message'=>lang('backend/tasks.messages.invalidData')] : $checked;
    }

    protected function saveWithImages(?object $original, array $permissions, callable $persist): array
    {
        $batch = new DocumentBatch($this->db);
        $committed = false;
        try {
            $result = parent::saveWithImages($original, $permissions, function () use ($persist, $original, $permissions, $batch): array {
                $saved = $persist();
                if ((! $saved['result'] && ($saved['changed'] ?? null) !== false) || $this->pendingDocuments === []): return $saved; endif;
                $uuid = $original?->uuid ?? $saved['uuid'];
                $adapter = config(\Config\Backend\Documents::class)->owners[$this->documentEntity];
                $task = (new $adapter())->find($this->db, $uuid, true);
                if ($task === null || $task->deleted_at !== null || $task->archived_at !== null || ($task->owner_deleted_at ?? null) !== null): throw new \DomainException('Inactive document owner.'); endif;
                $batch->add($this->documentEntity, $uuid, $this->pendingDocuments);
                if (! $saved['result']):
                    if (! $this->db->query('update tasks set updated_at=? where uuid=?', [date('Y-m-d H:i:s'), $uuid])): throw new \RuntimeException('Task timestamp update failed.'); endif;
                    [$column, $owner] = self::ownerContext($task);
                    $saved = ['result'=>true,'changed'=>true,'uuid'=>$uuid,'record'=>$this->getModal($uuid,$column,$owner,$permissions['show'] ?? false),'message'=>lang('backend/tasks.messages.saveSuccess')];
                endif;
                return $saved;
            });
            $committed = $result['result'] === true;
            return $result;
        } finally {
            if ($committed): $batch->commit(); else: $batch->rollback(); endif;
            $this->pendingDocuments = [];
        }
    }

    public function changeDeletion(string $uuid, string $action): array
    {
        if ($action !== 'hardDelete'): return parent::changeDeletion($uuid, $action); endif;
        $documents = new DocumentBatch($this->db);
        try {
            $this->db->transBegin();
            $documents->remove($this->documentEntity, $uuid);
            $result = parent::changeDeletion($uuid, $action);
            if (! $result['result']): $this->db->transRollback(); $documents->rollback(); return $result; endif;
            if (! $this->db->transStatus() || ! $this->db->transCommit()): throw new \RuntimeException('Task document deletion failed.'); endif;
        } catch (\Throwable $error) {
            $this->db->transRollback(); $this->db->resetTransStatus(); $documents->rollback();
            log_message('error', 'Task documents deletion: ' . $error->getMessage());
            return ['result'=>false,'message'=>lang('backend/tasks.messages.saveError')];
        }
        $result['cleanup'] = $documents->commit();
        if (! $result['cleanup']): $result['message'] .= ' ' . lang('backend/components/documents.errors.cleanup'); endif;
        return $result;
    }
}
