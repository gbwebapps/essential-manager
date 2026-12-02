<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Models;

use Modules\Backend\Template\Libraries\ImageTransaction;

/** Coordina immagini del proprietario e dei suoi task nella stessa transazione, con UUID ottenuti dal server. */
trait OwnerTaskImagePersistence
{
    use OwnerImagePersistence;

    /** @var mixed Payload multipart dei file dei task; validato prima di ogni scrittura. */
    private mixed $rawTaskImages = [];
    private array $taskImages = [];
    private array $taskImageTargets = [];
    private array $taskImageErrors = [];

    /** @param mixed $images File della sola richiesta; gli indici identificano operazioni, mai UUID o percorsi. @return self */
    public function withTaskImages(mixed $images): self
    {
        $this->rawTaskImages = $images;
        return $this;
    }

    /** @param array $items Task Add oppure operazioni Edit. @param bool $editing Contesto. @return void Verifica forma, associazione e checkImages prima della transazione. */
    private function prepareTaskImages(array $items, bool $editing): void
    {
        $this->taskImages = $this->taskImageTargets = $this->taskImageErrors = [];
        $invalid = lang('backend/components/uploadPreview.messages.validationErrors');
        if (! is_array($this->rawTaskImages) || count($this->rawTaskImages) > 100): $this->taskImageErrors['tasks'] = $invalid; return; endif;
        foreach ($this->rawTaskImages as $index => $files):
            if (! ctype_digit((string) $index) || ! isset($items[$index]) || ! is_array($items[$index])
                || ($editing && isset($items[$index]['deleted'])) || ! is_array($files)):
                $this->taskImageErrors['tasks'] = $invalid; continue;
            endif;
            $errors = \Modules\Backend\Template\Libraries\ImageValidation::errors($files);
            if ($errors !== []): $this->taskImageErrors['tasks'] = implode(' ', $errors); continue; endif;
            $filtered = array_filter($files, static fn ($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE);
            if ($filtered !== []): $this->taskImages[(int) $index] = $filtered; endif;
        endforeach;
    }

    /** @param array $task Task validato. @param string $owner UUID proprietario server. @param string|null $admin Identita server. @param int $index Posizione validata. @return string UUID generato dal modello, associato ai file senza accettare identita dal client. */
    protected function insertDraftTask(array $task, string $owner, ?string $admin, int $index): string
    {
        $uuid = parent::insertDraftTask($task, $owner, $admin, $index);
        $this->taskImageTargets[$index] = ['uuid'=>$uuid,'existing'=>false];
        return $uuid;
    }

    /** @param array $operation Operazione autorizzata. @param string $column Contesto server. @param string $owner UUID proprietario. @param string|null $admin Identita server. @param array $acl Permessi. @param int $index Indice validato. @return array Esito del task, comprese modifiche alle sole immagini. */
    protected function persistDraftTask(array $operation, string $column, string $owner, ?string $admin, array $acl, int $index): array
    {
        $saved = parent::persistDraftTask($operation, $column, $owner, $admin, $acl, $index);
        if (! $saved['result'] && ($saved['changed'] ?? null) !== false): return $saved; endif;
        $uuid = $saved['uuid'] ?? $operation['uuid'];
        $this->taskImageTargets[$index] = ['uuid'=>$uuid,'existing'=>isset($operation['uuid'])];
        if (isset($this->taskImages[$index])):
            $this->db->query('update tasks set updated_at=? where uuid=?', [date('Y-m-d H:i:s'),$uuid]);
            if (! $saved['result']):
                $record = model(\Modules\Backend\Tasks\Models\TaskModalModel::class)->getModal($uuid, $column, $owner, $acl['notes']['show'] ?? false);
                if (! $record): throw new \RuntimeException('Task image owner unavailable.'); endif;
                $saved = ['result'=>true,'changed'=>true,'uuid'=>$uuid,'record'=>$record];
            endif;
        endif;
        return $saved;
    }

    /** @param ImageTransaction $transaction Registro SQL/filesystem dell'entita proprietaria. @return void Carica soltanto sui task individuati dalle operazioni autorizzate. */
    private function uploadTaskImages(ImageTransaction $transaction): void
    {
        foreach ($this->taskImages as $index => $files):
            $target = $this->taskImageTargets[$index] ?? null;
            if ($target === null): throw new \RuntimeException('Unmapped task images.'); endif;
            $transaction->upload('tasks', $target['uuid'], $target['existing'], $files,
                fn (array $files, string $entity, string $uuid) => $this->getUploadService()->doUpload($files, $entity, $uuid),
                fn (array $names, string $uuid, string $entity, string $context): bool => $this->insertImages($names, $uuid, $entity, $context)
            );
        endforeach;
    }

    /** @return void Svuota tutti i riferimenti ai file al termine della richiesta. */
    private function clearTaskImages(): void
    {
        $this->rawTaskImages = $this->taskImages = $this->taskImageTargets = $this->taskImageErrors = [];
    }



    /** @param array $posts Campi non attendibili. @param bool $editing Contesto. @param array $taskNotePermissions ACL note. @return array Tutti gli errori dei campi e delle immagini prima delle scritture. */
    protected function validatePayload(array $posts, bool $editing, array $taskNotePermissions = []): array
    {
        $checked = parent::validatePayload($posts, $editing, $taskNotePermissions);
        $errors = ($checked['errors'] ?? []) + $this->imageErrors() + $this->taskImageErrors;
        return $errors === [] ? $checked : ['result'=>false,'errors'=>$errors,'message'=>lang('backend/' . $this->module . '.messages.validationErrors')];
    }

    /** @param array $posts Form Add e bozze. @param string|null $adminUuid Identita server. @param array $taskNotePermissions ACL note. @return array Salvataggio atomico con immagini. */
    public function add(array $posts, ?string $adminUuid = null, array $taskNotePermissions = []): array
    {
        $this->prepareTaskImages(is_array($posts['tasks'] ?? null) ? $posts['tasks'] : [], false);
        try {
            return $this->persistImages(null, fn (): array => parent::add($posts, $adminUuid, $taskNotePermissions), fn (ImageTransaction $batch) => $this->uploadTaskImages($batch));
        } finally { $this->clearTaskImages(); }
    }

    /** @param array $posts Form Edit e operazioni collegate. @param string|null $admin Identita server. @param array $acl ACL server. @return array Salvataggio atomico, senza perdere le bozze su errore. */
    public function saveEditor(array $posts, ?string $admin, array $acl): array
    {
        try { $related = json_decode(is_string($posts['related'] ?? null) ? $posts['related'] : '', true, 64, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { $related = []; }
        $this->prepareTaskImages(is_array($related['task'] ?? null) ? $related['task'] : [], true);
        try {
            return $this->persistImages(is_string($posts['uuid'] ?? null) ? $posts['uuid'] : null, fn (): array => parent::saveEditor($posts, $admin, $acl), fn (ImageTransaction $batch) => $this->uploadTaskImages($batch));
        } finally { $this->clearTaskImages(); }
    }
}
