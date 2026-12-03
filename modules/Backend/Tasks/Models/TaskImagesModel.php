<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Models;

use App\Libraries\ImageFileSystemService;
use CodeIgniter\HTTP\Files\UploadedFile;
use Modules\Backend\Tasks\Libraries\TaskImageAccess;

/** Riusa upload e validazione nativi per i form del task, nella transazione del form. */
class TaskImagesModel extends TaskModalModel
{
    /** @var array<array-key, mixed> File della richiesta corrente da validare, mai percorsi forniti dal form. */
    private array $pendingImages = [];

    /** @param array $images File ricevuti dal controller, conservando le chiavi delle anteprime. @return self */
    public function withImages(array $images): self
    {
        $this->pendingImages = $images;
        return $this;
    }

    /**
     * Ripulisce solo la cartella di un UUID generato/validato dal server, dopo rollback o commit di eliminazione.
     * @param string $uuid Identificativo del task, mai un percorso del browser.
     * @return void Gli errori filesystem sono registrati senza trasformare un commit gia concluso in errore SQL.
     */
    public static function removeTaskFiles(string $uuid): void
    {
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) !== 1):
            throw new \InvalidArgumentException('Invalid task image UUID.');
        endif;
        $uuid = strtolower($uuid);
        try {
            if (! ImageFileSystemService::removeAllImages('tasks', $uuid)):
                log_message('error', 'Task image cleanup incomplete: ' . $uuid);
            endif;
        } catch (\Throwable $error) {
            log_message('error', 'Task image cleanup: ' . $error->getMessage());
        }
    }

    /**
     * Aggrega checkImages agli errori del task; le note sono validate dal salvataggio condiviso.
     * @param array $posts Campi non attendibili del form Tasks/Studio Add/Edit.
     * @param object|null $original Task autorizzato in Edit, null per Add.
     * @return array Esito e contesto normalizzati oppure tutti gli errori, senza scritture.
     */
    public function validateForm(array $posts, ?object $original = null): array
    {
        $checked = parent::validateForm($posts, $original);
        $errors = $checked['errors'] ?? [];
        $files = [];
        foreach ($this->pendingImages as $key => $file):
            if (! $file instanceof UploadedFile):
                $errors['images'] = lang('backend/tasks.messages.invalidData');
            else:
                $files[$key] = $file;
            endif;
        endforeach;
        $validator = service('validation')->reset()->setRules(['images'=>['rules'=>['permit_empty','checkImages']]]);
        $validator->run(['images'=>$files]);
        $errors += $validator->getErrors();
        return $errors !== [] ? ['result'=>false,'errors'=>$errors,'message'=>lang('backend/tasks.messages.invalidData')] : $checked;
    }

    /**
     * Valida il form autonomo come UploadPreview, senza aggiornare campi, passi, note o riferimenti del task.
     * @param array $posts Parametri nascosti non attendibili: uuid, entity, context.
     * @param array $images File ricevuti, con identificativi originali delle anteprime.
     * @param object $admin Amministratore autenticato dal controller.
     * @param bool $studio Contesto fissato dal controller di rotta, mai accettato dal client.
     * @return array Contratto UploadPreview: result/message oppure imagesErrors indicizzati per anteprima.
     */
    public function saveStandaloneImages(array $posts, array $images, object $admin, bool $studio = false): array
    {
        $native = model(\App\Models\Backend\Components\UploadPreviewModel::class);
        $rules = $native->uploadPreviewHiddenRules();
        $rules['entity']['rules'] = ['required','in_list[tasks]'];
        $rules['context']['rules'] = ['required','in_list[edit]'];
        $validator = service('validation')->reset()->setRules($rules);
        if (! $validator->run($posts) || array_diff(array_keys($posts), ['uuid','entity','context'])):
            $errors = $validator->getErrors() ?: [lang('backend/tasks.messages.invalidData')];
            return ['result'=>false,'message'=>ui_message('backend/components/uploadPreview.messages.validationToastErrors', [implode('<br>',array_map('esc', $errors))], lang('backend/components/uploadPreview.messages.validationToastErrors'))];
        endif;
        $original = model(\Modules\Backend\Tasks\Models\TasksModel::class)->getByUUID(strtolower($posts['uuid']))['row'] ?? null;
        if (! $original || ((int) $original->is_studio === 1) !== $studio || ! TaskImageAccess::canEdit($admin, $original)):
            return ['result'=>false,'message'=>lang('backend/global.errors.err403')];
        endif;
        $images = array_filter($images, static fn ($file): bool => ! $file instanceof UploadedFile || $file->getError() !== UPLOAD_ERR_NO_FILE);
        if ($images === []): return ['result'=>false,'message'=>lang('backend/components/uploadPreview.messages.imagesRequired')]; endif;
        $validator = service('validation')->reset()->setRules($native->uploadPreviewImagesRules());
        if (! $validator->run(['images'=>$images])):
            return ['result'=>false,'imagesErrors'=>$validator->getErrors(),'message'=>lang('backend/components/uploadPreview.messages.validationErrors')];
        endif;
        $this->withImages($images);
        $result = $this->saveWithImages($original, [], function () use ($original, $admin, $studio): array {
            [$column, $owner] = self::ownerContext($original);
            $this->lockOwner($column, $owner);
            $locked = $this->db->query('select uuid from tasks where uuid=? for update', [$original->uuid])->getRow();
            $current = $locked ? ($this->getByUUID($original->uuid)['row'] ?? null) : null;
            if (! $current || self::ownerContext($current) !== [$column, $owner]
                || ((int) $current->is_studio === 1) !== $studio || ! TaskImageAccess::canEdit($admin, $current)):
                return ['result'=>false,'message'=>lang('backend/global.errors.err403')];
            endif;
            return ['result'=>false,'changed'=>false];
        });
        if (! $result['result']): return $result; endif;
        log_admin_activity('SAVE_IMAGES', 'tasks', 'Salvataggio immagini del task.', $admin);
        return ['result'=>true,'message'=>lang('backend/components/uploadPreview.messages.saveImagesSuccess')];
    }

    /**
     * Salva task, passi, note e nuove immagini insieme; il rollback conserva i file gia presenti.
     * @param array $posts Campi del form; i file provengono esclusivamente da withImages().
     * @param object|null $original Task autorizzato dal controller in Edit, null per Add.
     * @param string|null $adminUuid Identita autenticata, stabilita dal controller.
     * @param bool $canComplete Permesso server sul completamento.
     * @param array<string,bool> $permissions Permessi server delle note.
     * @return array Esito condiviso del task oppure errori; nessuna immagine orfana in caso di errore.
     */
    public function saveForm(array $posts, ?object $original, ?string $adminUuid, bool $canComplete, array $permissions): array
    {
        return $this->saveWithImages($original, $permissions, fn (): array => parent::saveForm($posts, $original, $adminUuid, $canComplete, $permissions));
    }

    /**
     * Esegue un salvataggio autorizzato e l'upload nella medesima transazione, compensando i file su errore.
     * @param object|null $original Task esistente oppure null per Add.
     * @param array $permissions Permessi delle note per la rilettura del record.
     * @param callable $persist Scrittura dei dati del form oppure controllo con lock dello Show.
     * @return array Esito del salvataggio comune.
     */
    protected function saveWithImages(?object $original, array $permissions, callable $persist): array
    {
        try {
            return (new \Modules\Backend\Template\Libraries\ImageTransaction($this->db))->save(
                'tasks', $this->pendingImages, $original?->uuid, $persist,
                fn (array $files, string $entity, string $uuid) => $this->getUploadService()->doUpload($files, $entity, $uuid),
                fn (array $names, string $uuid, string $entity, string $context): bool => $this->insertImages($names, $uuid, $entity, $context),
                function (string $uuid) use ($original, $permissions): array {
                    $this->db->query('update tasks set updated_at=? where uuid=?', [date('Y-m-d H:i:s'),$uuid]);
                    [$column, $owner] = self::ownerContext($original);
                    $record = $this->getModal($uuid, $column, $owner, $permissions['show'] ?? false);
                    if ($record === null): throw new \RuntimeException('Saved Task unavailable.'); endif;
                    return ['result'=>true,'changed'=>true,'uuid'=>$uuid,'record'=>$record,'message'=>lang('backend/tasks.messages.saveSuccess')];
                }
            );
        } finally { $this->pendingImages = []; }
    }
}
