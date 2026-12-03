<?php declare(strict_types = 1);

namespace Modules\Backend\Applications\Models;

use App\Libraries\Documents\DocumentBatch;
use App\Validation\Backend\DocumentsRules;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Coordina i documenti dell'applicazione con la transazione giÃ  usata da immagini e bozze. */
class ApplicationsDocumentsModel extends ApplicationsImagesModel
{
    private mixed $rawTaskDocuments = [];
    private array $taskDocuments = [];
    private array $taskDocumentTargets = [];
    private array $taskDocumentErrors = [];

    /** Gli indici individuano operazioni validate, mai UUID o percorsi forniti dal client. */
    public function withTaskDocuments(mixed $files): self
    {
        $this->rawTaskDocuments = $files;
        return $this;
    }

    private function prepareTaskDocuments(array $items, bool $editing): void
    {
        $this->taskDocuments = $this->taskDocumentTargets = $this->taskDocumentErrors = [];
        $invalid = lang('backend/applications.messages.invalidData');
        if (! is_array($this->rawTaskDocuments) || count($this->rawTaskDocuments) > 100): $this->taskDocumentErrors['tasks'] = $invalid; return; endif;
        foreach ($this->rawTaskDocuments as $index => $files):
            if (! ctype_digit((string) $index) || ! isset($items[$index]) || ! is_array($items[$index]) || ($editing && isset($items[$index]['deleted'])) || ! is_array($files)):
                $this->taskDocumentErrors['tasks'] = $invalid; continue;
            endif;
            $valid = [];
            foreach ($files as $key => $file):
                if (! $file instanceof UploadedFile): $this->taskDocumentErrors['tasks'] = $invalid;
                elseif ($file->getError() !== UPLOAD_ERR_NO_FILE): $valid[$key] = $file; endif;
            endforeach;
            $validator = service('validation')->reset()->setRules(['documents'=>['rules'=>['permit_empty','checkDocuments']]]);
            $validator->run(['documents'=>$valid]);
            $errors = DocumentsRules::formErrors($validator->getErrors());
            if ($errors !== []): $this->taskDocumentErrors['tasks'] = implode(' ', $errors);
            elseif ($valid !== []): $this->taskDocuments[(int) $index] = $valid; endif;
        endforeach;
    }

    public function add(array $posts, ?string $adminUuid = null, array $taskNotePermissions = []): array
    {
        $this->prepareTaskDocuments(is_array($posts['tasks'] ?? null) ? $posts['tasks'] : [], false);
        return parent::add($posts, $adminUuid, $taskNotePermissions);
    }

    public function saveEditor(array $posts, ?string $admin, array $acl): array
    {
        try { $related = json_decode(is_string($posts['related'] ?? null) ? $posts['related'] : '', true, 64, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { $related = []; }
        $this->prepareTaskDocuments(is_array($related['task'] ?? null) ? $related['task'] : [], true);
        return parent::saveEditor($posts, $admin, $acl);
    }

    protected function insertDraftTask(array $task, string $owner, ?string $admin, int $index): string
    {
        $uuid = parent::insertDraftTask($task, $owner, $admin, $index);
        $this->taskDocumentTargets[$index] = $uuid;
        return $uuid;
    }

    protected function persistDraftTask(array $operation, string $column, string $owner, ?string $admin, array $acl, int $index): array
    {
        $saved = parent::persistDraftTask($operation, $column, $owner, $admin, $acl, $index);
        if (! $saved['result'] && ($saved['changed'] ?? null) !== false): return $saved; endif;
        $uuid = $saved['uuid'] ?? $operation['uuid'];
        $this->taskDocumentTargets[$index] = $uuid;
        if (isset($this->taskDocuments[$index])):
            if (! $this->db->query('update tasks set updated_at=? where uuid=?', [date('Y-m-d H:i:s'), $uuid])): throw new \RuntimeException('Task document timestamp failed.'); endif;
            if (! $saved['result']):
                $record = model(\Modules\Backend\Tasks\Models\TaskModalModel::class)->getModal($uuid, $column, $owner, $acl['notes']['show'] ?? false);
                if (! $record): throw new \RuntimeException('Task document owner unavailable.'); endif;
                $saved = ['result'=>true,'changed'=>true,'uuid'=>$uuid,'record'=>$record];
            endif;
        endif;
        return $saved;
    }

    private function saveTaskDocuments(DocumentBatch $batch): void
    {
        foreach ($this->taskDocuments as $index => $files):
            $uuid = $this->taskDocumentTargets[$index] ?? null;
            if ($uuid === null): throw new \RuntimeException('Unmapped task documents.'); endif;
            $batch->add('tasks', $uuid, $files);
        endforeach;
    }

    private array $pendingDocuments = [];
    private ?DocumentBatch $deletingDocuments = null;

    public function withDocuments(array $files): self
    {
        $this->pendingDocuments = array_filter($files, static fn ($file): bool => ! $file instanceof UploadedFile || $file->getError() !== UPLOAD_ERR_NO_FILE);
        return $this;
    }

    protected function validatePayload(array $posts, bool $editing, array $taskNotePermissions = []): array
    {
        $checked = parent::validatePayload($posts, $editing, $taskNotePermissions);
        $errors = ($checked['errors'] ?? []) + $this->taskDocumentErrors;
        $files = [];
        foreach ($this->pendingDocuments as $key => $file):
            if (! $file instanceof UploadedFile): $errors['documents'] = lang('backend/applications.messages.invalidData');
            else: $files[$key] = $file; endif;
        endforeach;
        $validation = service('validation')->reset()->setRules(['documents'=>['rules'=>['permit_empty','checkDocuments']]]);
        $validation->run(['documents'=>$files]);
        $errors += DocumentsRules::formErrors($validation->getErrors());
        return $errors === [] ? $checked : ['result'=>false,'errors'=>$errors,'message'=>lang('backend/applications.messages.validationErrors')];
    }

    protected function persistImages(?string $uuid, callable $persist, ?callable $additional = null): array
    {
        $documents = new DocumentBatch($this->db);
        $committed = false;
        try {
            $result = parent::persistImages($uuid, function () use ($uuid, $persist, $documents): array {
                $saved = $persist();
                if (! $saved['result'] && ($saved['changed'] ?? null) !== false): return $saved; endif;
                $this->saveTaskDocuments($documents);
                if ($this->pendingDocuments === []): return $saved; endif;
                $owner = $uuid ?? $saved['uuid'];
                $record = (new \Modules\Backend\Applications\Libraries\ApplicationDocumentsOwner())->find($this->db, $owner, true);
                if ($record === null || $record->deleted_at !== null || $record->project_deleted_at !== null): throw new \DomainException('Inactive application document owner.'); endif;
                $documents->add('applications', $owner, $this->pendingDocuments);
                if (! $saved['result']):
                    if (! $this->db->query('update applications set updated_at=? where uuid=?', [date('Y-m-d H:i:s'), $owner])): throw new \RuntimeException('Application timestamp update failed.'); endif;
                    $saved = ['result'=>true,'changed'=>true,'uuid'=>$owner,'row'=>$this->getByUUID($owner)['row'],'message'=>lang('backend/applications.messages.editSuccess')];
                endif;
                return $saved;
            }, $additional);
            $committed = $result['result'] === true;
            return $result;
        } finally {
            if ($committed): $documents->commit(); else: $documents->rollback(); endif;
            $this->pendingDocuments = [];
            $this->rawTaskDocuments = $this->taskDocuments = $this->taskDocumentTargets = $this->taskDocumentErrors = [];
        }
    }

    public function hardDelete(array $posts): array
    {
        $this->deletingDocuments = new DocumentBatch($this->db);
        $committed = false;
        try {
            $result = parent::hardDelete($posts);
            $committed = $result['result'] === true;
            if ($committed):
                $result['cleanup'] = $this->deletingDocuments->commit();
                if (! $result['cleanup']): $result['message'] .= ' ' . lang('backend/components/documents.errors.cleanup'); endif;
            endif;
            return $result;
        } finally {
            if (! $committed): $this->deletingDocuments->rollback(); endif;
            $this->deletingDocuments = null;
        }
    }

    protected function deleteOwner(array $posts): array
    {
        $this->deletingDocuments->remove('applications', $posts['uuid']);
        return parent::deleteOwner($posts);
    }
}
