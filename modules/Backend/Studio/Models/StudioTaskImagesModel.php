<?php declare(strict_types = 1);

namespace Modules\Backend\Studio\Models;

use App\Libraries\ImageFileSystemService;
use CodeIgniter\HTTP\Files\UploadedFile;
use Modules\Backend\Tasks\Models\TaskModalModel;

/** Riusa upload e validazione nativi per i form del task Studio, nella transazione del form. */
class StudioTaskImagesModel extends TaskModalModel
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
                log_message('error', 'Studio task image cleanup incomplete: ' . $uuid);
            endif;
        } catch (\Throwable $error) {
            log_message('error', 'Studio task image cleanup: ' . $error->getMessage());
        }
    }

    /**
     * Aggrega checkImages agli errori del task; le note sono validate dal salvataggio condiviso.
     * @param array $posts Campi non attendibili del form Studio Add/Edit.
     * @param object|null $original Task autorizzato in Edit, null per Add.
     * @return array Esito e contesto normalizzati oppure tutti gli errori, senza scritture.
     */
    public function validateForm(array $posts, ?object $original = null): array
    {
        $checked = parent::validateForm($posts, $original);
        $errors = $checked['errors'] ?? [];
        if (($posts['context'] ?? null) !== 'studio' || ($original !== null && (int) $original->is_studio !== 1)):
            $errors['context'] = lang('backend/tasks.messages.invalidData');
        endif;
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
     * @return array Contratto UploadPreview: result/message oppure imagesErrors indicizzati per anteprima.
     */
    public function saveStandaloneImages(array $posts, array $images, object $admin): array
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
        if (! $original || (int) $original->is_studio !== 1 || $original->deleted_at !== null || $original->archived_at !== null):
            return ['result'=>false,'message'=>lang('backend/global.errors.err403')];
        endif;
        $images = array_filter($images, static fn ($file): bool => ! $file instanceof UploadedFile || $file->getError() !== UPLOAD_ERR_NO_FILE);
        if ($images === []): return ['result'=>false,'message'=>lang('backend/components/uploadPreview.messages.imagesRequired')]; endif;
        $validator = service('validation')->reset()->setRules($native->uploadPreviewImagesRules());
        if (! $validator->run(['images'=>$images])):
            return ['result'=>false,'imagesErrors'=>$validator->getErrors(),'message'=>lang('backend/components/uploadPreview.messages.validationErrors')];
        endif;
        $this->withImages($images);
        $result = $this->saveWithImages($original, [], function () use ($original): array {
            $locked = $this->db->query('select is_studio, deleted_at, archived_at from tasks where uuid=? for update', [$original->uuid])->getRow();
            if (! $locked || (int) $locked->is_studio !== 1 || $locked->deleted_at !== null || $locked->archived_at !== null):
                return ['result'=>false,'message'=>lang('backend/global.errors.err403')];
            endif;
            return ['result'=>false,'changed'=>false];
        });
        if (! $result['result']): return $result; endif;
        log_admin_activity('SAVE_IMAGES', 'Studio tasks', 'Salvataggio immagini del task Studio.', $admin);
        return ['result'=>true,'message'=>lang('backend/components/uploadPreview.messages.saveImagesSuccess')];
    }

    /**
     * Protegge le varianti esistenti solo quando il servizio nativo potrebbe sovrascriverle.
     * @param string $uuid UUID del task gia bloccato nella transazione.
     * @param string[] $filenames Nomi letti dal database, validati come nomi semplici.
     * @param array<string,?string> $backups Mappa percorso originale/copia privata temporanea; null per varianti assenti.
     * @return void Le copie sono eliminate nel finally sia dopo commit sia dopo rollback.
     */
    private function backupImages(string $uuid, array $filenames, array &$backups): void
    {
        foreach ($filenames as $filename):
            foreach (['large','medium','small'] as $size):
                $path = rtrim(FCPATH, '/\\') . '/images/backend/tasks/' . $uuid . '/' . $size . '/' . $filename;
                if (! is_file($path)): $backups[$path] = null; continue; endif;
                $backup = tempnam(sys_get_temp_dir(), 'studio-image-');
                if ($backup === false): throw new \RuntimeException('Image backup unavailable.'); endif;
                try {
                    if (! copy($path, $backup)): throw new \RuntimeException('Image backup failed.'); endif;
                } catch (\Throwable $error) { @unlink($backup); throw $error; }
                $backups[$path] = $backup;
            endforeach;
        endforeach;
    }

    /** @param array<string,?string> $backups Copie delle sole varianti del task. @return void Ripristina i byte precedenti durante un rollback. */
    private function restoreImages(array $backups): void
    {
        foreach ($backups as $path => $backup):
            try {
                $restored = $backup === null ? (! is_file($path) || unlink($path)) : copy($backup, $path);
                if (! $restored): log_message('error', 'Studio image rollback incomplete.'); endif;
            } catch (\Throwable $error) { log_message('error', 'Studio image rollback: ' . $error->getMessage()); }
        endforeach;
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
    private function saveWithImages(?object $original, array $permissions, callable $persist): array
    {
        $uuid = null;
        $uploadedFilenames = [];
        $originalFilenames = [];
        $backups = [];
        try {
            $this->db->transBegin();
            $saved = $persist();
            if (! $saved['result'] && ($saved['changed'] ?? null) !== false):
                $this->db->transRollback();
                $this->db->resetTransStatus();
                return $saved;
            endif;
            $uuid = $original?->uuid ?? $saved['uuid'];
            if ($this->pendingImages !== []):
                if ($original !== null):
                    $originalFilenames = array_values(array_unique(array_column($this->db->query("select filename from images where entity='tasks' and entity_uuid=? for update", [$uuid])->getResultArray(), 'filename')));
                    $needsBackup = (bool) setting('Backend\Upload')->overwriteImages;
                    foreach ($originalFilenames as $filename):
                        if (basename($filename) !== $filename || str_contains($filename, '\\')): throw new \RuntimeException('Invalid stored image filename.'); endif;
                        if (! is_file(rtrim(FCPATH, '/\\') . '/images/backend/tasks/' . $uuid . '/large/' . $filename)): $needsBackup = true; endif;
                    endforeach;
                    if ($needsBackup): $this->backupImages($uuid, $originalFilenames, $backups); endif;
                endif;
                $filenames = $this->getUploadService()->doUpload($this->pendingImages, 'tasks', $uuid);
                $uploadedFilenames = $filenames ?: [];
                if ($filenames === false || count($filenames) !== count($this->pendingImages)
                    || ! $this->insertImages($filenames, $uuid, 'tasks', $original === null ? 'add' : 'edit')):
                    throw new \RuntimeException('Studio task image upload incomplete.');
                endif;
                if (! $saved['result']):
                    $this->db->query('update tasks set updated_at=? where uuid=?', [date('Y-m-d H:i:s'),$uuid]);
                    $record = $this->getModal($uuid, 'is_studio', '1', $permissions['show'] ?? false);
                    if ($record === null): throw new \RuntimeException('Saved Studio task unavailable.'); endif;
                    $saved = ['result'=>true,'changed'=>true,'uuid'=>$uuid,'record'=>$record,'message'=>lang('backend/tasks.messages.saveSuccess')];
                endif;
            endif;
            if (! $this->db->transStatus() || ! $this->db->transCommit()):
                throw new \RuntimeException('Studio task image transaction failed.');
            endif;
            return $saved;
        } catch (\Throwable $error) {
            // Compensa il filesystem prima di rilasciare i lock del task e delle immagini.
            try {
                if ($uuid !== null):
                    if ($original === null):
                        self::removeTaskFiles($uuid);
                    else:
                        foreach (array_diff($uploadedFilenames, $originalFilenames) as $filename):
                            ImageFileSystemService::removeSingleImage('tasks', $uuid, $filename);
                        endforeach;
                    endif;
                endif;
            } catch (\Throwable $cleanupError) { log_message('error', 'Studio image cleanup: ' . $cleanupError->getMessage()); }
            $this->restoreImages($backups);
            $this->db->transRollback();
            $this->db->resetTransStatus();
            log_message('error', 'Studio task images: ' . $error->getMessage());
            return ['result'=>false,'message'=>lang('backend/components/uploadPreview.messages.saveImagesError')];
        } finally {
            foreach ($backups as $backup):
                try {
                    if ($backup !== null && is_file($backup) && ! unlink($backup)): log_message('error', 'Studio image backup cleanup failed.'); endif;
                } catch (\Throwable $error) { log_message('error', 'Studio image backup cleanup: ' . $error->getMessage()); }
            endforeach;
            $this->pendingImages = [];
        }
    }
}
