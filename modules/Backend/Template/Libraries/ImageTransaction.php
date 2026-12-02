<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Libraries;

use App\Libraries\ImageFileSystemService;
use CodeIgniter\Database\BaseConnection;

/** Coordina SQL e filesystem per le immagini delle entita Manager, senza duplicare gli uploader nativi. */
class ImageTransaction
{
    /** @param BaseConnection $db Connessione condivisa con il model chiamante. */
    public function __construct(private BaseConnection $db) {}

    /** @param string $entity Tabella fissata dal codice. @param string|null $uuid UUID server. @return void Rifiuta percorsi arbitrari. */
    private static function checkContext(string $entity, ?string $uuid): void
    {
        if (! in_array($entity, ['tasks','projects','applications'], true)
            || ($uuid !== null && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) !== 1)):
            throw new \InvalidArgumentException('Invalid image context.');
        endif;
    }

    /** @param string $entity Entita server. @param string $uuid UUID persistito. @return void Pulizia post-commit, con errori registrati. */
    public static function removeFiles(string $entity, string $uuid): void
    {
        self::checkContext($entity, $uuid);
        try {
            if (! ImageFileSystemService::removeAllImages($entity, strtolower($uuid))): log_message('error', 'Image cleanup incomplete: ' . $entity . '/' . $uuid); endif;
        } catch (\Throwable $error) { log_message('error', 'Image cleanup: ' . $error->getMessage()); }
    }

    /**
     * Protegge le varianti esistenti solo quando il servizio nativo potrebbe sovrascriverle.
     * @param string $entity Entita scelta dal server.
     * @param string $uuid UUID del record gia bloccato nella transazione.
     * @param string[] $filenames Nomi letti dal database, validati come nomi semplici.
     * @param array<string,?string> $backups Mappa percorso originale/copia privata temporanea; null per varianti assenti.
     * @return void Le copie sono eliminate nel finally sia dopo commit sia dopo rollback.
     */
    private function backupImages(string $entity, string $uuid, array $filenames, array &$backups): void
    {
        foreach ($filenames as $filename):
            foreach (['large','medium','small'] as $size):
                $path = rtrim(FCPATH, '/\\') . '/images/backend/' . $entity . '/' . $uuid . '/' . $size . '/' . $filename;
                if (! is_file($path)): $backups[$path] = null; continue; endif;
                $backup = tempnam(sys_get_temp_dir(), 'entity-image-');
                if ($backup === false): throw new \RuntimeException('Image backup unavailable.'); endif;
                try {
                    if (! copy($path, $backup)): throw new \RuntimeException('Image backup failed.'); endif;
                } catch (\Throwable $error) { @unlink($backup); throw $error; }
                $backups[$path] = $backup;
            endforeach;
        endforeach;
    }

    /** @param array<string,?string> $backups Copie delle sole varianti del proprietario. @return void Ripristina i byte precedenti durante un rollback. */
    private function restoreImages(array $backups): void
    {
        foreach ($backups as $path => $backup):
            try {
                $restored = $backup === null ? (! is_file($path) || unlink($path)) : copy($backup, $path);
                if (! $restored): log_message('error', 'Entity image rollback incomplete.'); endif;
            } catch (\Throwable $error) { log_message('error', 'Entity image rollback: ' . $error->getMessage()); }
        endforeach;
    }


    /** @var array<int,array> Registro privato delle sole scritture filesystem della transazione corrente. */
    private array $uploads = [];

    /**
     * Scrive immagini gia validate nella transazione corrente e registra ogni compensazione prima dell'upload.
     * @param string $entity Entita fissata dal codice.
     * @param string $uuid UUID generato o letto dal server.
     * @param bool $existing False soltanto per un record appena creato nella stessa transazione.
     * @param array $files File con chiavi anteprima conservate.
     * @param callable $upload Uploader nativo del model chiamante.
     * @param callable $insert Inserimento immagini nativo del model chiamante.
     * @return void Gli errori annullano l'intero gruppo, inclusi i file di altri task appena scritti.
     */
    public function upload(string $entity, string $uuid, bool $existing, array $files, callable $upload, callable $insert): void
    {
        self::checkContext($entity, $uuid);
        if ($files === []): return; endif;
        $this->uploads[] = ['entity'=>$entity,'uuid'=>$uuid,'existing'=>$existing,'written'=>[],'original'=>[],'backups'=>[]];
        $entry = &$this->uploads[array_key_last($this->uploads)];
        if ($existing):
            $entry['original'] = array_values(array_unique(array_column($this->db->query('select filename from images where entity=? and entity_uuid=? for update', [$entity,$uuid])->getResultArray(), 'filename')));
            $needsBackup = (bool) setting('Backend\Upload')->overwriteImages;
            foreach ($entry['original'] as $filename):
                if (basename($filename) !== $filename || str_contains($filename, '\\')): throw new \RuntimeException('Invalid stored image filename.'); endif;
                if (! is_file(rtrim(FCPATH, '/' . chr(92)) . '/images/backend/' . $entity . '/' . $uuid . '/large/' . $filename)): $needsBackup = true; endif;
            endforeach;
            if ($needsBackup): $this->backupImages($entity, $uuid, $entry['original'], $entry['backups']); endif;
        endif;
        $filenames = $upload($files, $entity, $uuid);
        $entry['written'] = $filenames ?: [];
        if ($filenames === false || count($filenames) !== count($files)
            || ! $insert($filenames, $uuid, $entity, $existing ? 'edit' : 'add')):
            throw new \RuntimeException('Entity image upload incomplete.');
        endif;
    }

    /** @return void Ripristina file e varianti in ordine inverso prima di rilasciare i lock SQL. */
    private function rollbackUploads(): void
    {
        foreach (array_reverse($this->uploads) as $entry):
            try {
                if (! $entry['existing']): self::removeFiles($entry['entity'], $entry['uuid']);
                else:
                    foreach (array_diff($entry['written'], $entry['original']) as $filename):
                        ImageFileSystemService::removeSingleImage($entry['entity'], $entry['uuid'], $filename);
                    endforeach;
                endif;
            } catch (\Throwable $error) { log_message('error', 'Entity image cleanup: ' . $error->getMessage()); }
            $this->restoreImages($entry['backups']);
        endforeach;
    }

    /**
     * @param string $entity Entita del form, fissata dal model.
     * @param array $images File validati del form principale.
     * @param string|null $originalUuid UUID esistente; null in Add.
     * @param callable $persist Salvataggio autorizzato di proprietario, task, passi e note.
     * @param callable $upload Uploader nativo.
     * @param callable $insert Inserimento immagini nativo.
     * @param callable $finishImageOnly Rilettura quando cambiano soltanto le immagini principali.
     * @param callable|null $additional Altri upload gia validati, con UUID ottenuti dal salvataggio server.
     * @return array Esito atomico del gruppo, senza record o file parziali su errore.
     */
    public function save(string $entity, array $images, ?string $originalUuid, callable $persist, callable $upload, callable $insert, callable $finishImageOnly, ?callable $additional = null): array
    {
        self::checkContext($entity, $originalUuid);
        try {
            $this->db->transBegin();
            $saved = $persist();
            if (! $saved['result'] && ($saved['changed'] ?? null) !== false):
                $this->db->transRollback(); $this->db->resetTransStatus(); return $saved;
            endif;
            $uuid = $originalUuid ?? $saved['uuid'];
            self::checkContext($entity, $uuid);
            $this->upload($entity, $uuid, $originalUuid !== null, $images, $upload, $insert);
            if ($images !== [] && ! $saved['result']): $saved = $finishImageOnly($uuid); endif;
            if ($additional !== null): $additional($this); endif;
            if (! $this->db->transStatus() || ! $this->db->transCommit()): throw new \RuntimeException('Entity image transaction failed.'); endif;
            return $saved;
        } catch (\Throwable $error) {
            $this->rollbackUploads();
            $this->db->transRollback(); $this->db->resetTransStatus();
            log_message('error', 'Entity images: ' . $error->getMessage());
            return ['result'=>false,'message'=>lang('backend/components/uploadPreview.messages.saveImagesError')];
        } finally {
            foreach ($this->uploads as $entry):
                foreach ($entry['backups'] as $backup):
                    try {
                        if ($backup !== null && is_file($backup) && ! unlink($backup)): log_message('error', 'Entity image backup cleanup failed.'); endif;
                    } catch (\Throwable $error) { log_message('error', 'Entity image backup cleanup: ' . $error->getMessage()); }
                endforeach;
            endforeach;
            $this->uploads = [];
        }
    }

    /**
     * @param string $entity Entita fissata dal model.
     * @param callable $persist Cancellazione autorizzata del proprietario, nella stessa connessione.
     * @return array Esito; i file si rimuovono soltanto dopo il commit SQL.
     */
    public function delete(string $entity, callable $persist): array
    {
        self::checkContext($entity, null);
        try {
            $this->db->transBegin();
            $saved = $persist();
            if (! $saved['result']): $this->db->transRollback(); $this->db->resetTransStatus(); return $saved; endif;
            self::checkContext($entity, $saved['uuid']);
            $this->db->query('delete from images where entity=? and entity_uuid=?', [$entity,$saved['uuid']]);
            if (! $this->db->transStatus() || ! $this->db->transCommit()): throw new \RuntimeException('Image deletion transaction failed.'); endif;
        } catch (\Throwable $error) {
            $this->db->transRollback(); $this->db->resetTransStatus();
            log_message('error', 'Owner image deletion: ' . $error->getMessage());
            return ['result'=>false,'message'=>lang('backend/' . $entity . '.messages.deleteError')];
        }
        self::removeFiles($entity, $saved['uuid']);
        return $saved;
    }
}
