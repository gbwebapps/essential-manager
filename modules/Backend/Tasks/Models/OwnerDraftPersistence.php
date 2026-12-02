<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Models;

use Modules\Backend\Tasks\Models\TaskModalModel;
use Modules\Backend\Tasks\Models\TasksModel;
use Modules\Backend\Notes\Models\NotesModel;

/** Valida le bozze dei dati collegati e le salva nella transazione dell'entità proprietaria. */
trait OwnerDraftPersistence
{
    /**
     * Calcola la versione di campi e passi senza includere contenuti delle note non autorizzati.
     * @param object $task Task già letto nel contesto autorizzato.
     * @return string Impronta dei dati persistiti usata per rilevare modifiche concorrenti.
     */
    public static function taskVersion(object $task): string
    {
        return TasksModel::taskVersion($task);
    }

    /**
     * Espone alla bozza soltanto i dati del record e delle note già autorizzati dal chiamante.
     * @param object $record Task completo oppure nota dell'entità proprietaria.
     * @param string $kind Tipo interno task/note.
     * @return array Dati riapribili nell'editor, con versioni originali e identità dei passi.
     */
    public static function recordData(object $record, string $kind): array
    {
        if ($kind === 'note'):
            return ['uuid' => $record->uuid, 'content' => $record->content, 'version' => hash('sha256', $record->content)];
        endif;
        $notes = static fn (array $items): array => array_map(static fn (object $note): array => [
            'uuid' => $note->uuid, 'content' => $note->content, 'version' => hash('sha256', $note->content),
        ], $items);
        return [
            'uuid' => $record->uuid, 'version' => self::taskVersion($record),
            'title' => $record->title, 'description' => $record->description ?? '', 'status' => $record->status,
            'notes' => $notes($record->notes ?? []),
            'steps' => array_map(static fn (object $step): array => [
                'uuid' => $step->uuid, 'title' => $step->title, 'completed' => (bool) $step->completed,
                'notes' => $notes($step->notes ?? []),
            ], $record->steps),
        ];
    }

    /**
     * Controlla una sola operazione senza aprire transazioni né scrivere record.
     * @param array $operation Identità/versione e dati, oppure deleted=1.
     * @param string $kind Tipo determinato dal controller.
     * @param string $owner UUID dell'entità proprietaria autorizzata.
     * @param array $acl Permessi server distinti per task, note e completamento.
     * @return array Data per l'editor e operation per il commit, oppure errori.
     */
    public function validateOperation(array $operation, string $kind, string $owner, array $acl): array
    {
        [, $ownerColumn] = $this->draftContext();
        $invalid = lang('backend/' . $this->module . '.messages.invalidData');
        if ( ! in_array($kind, ['task', 'note'], true) || array_diff(array_keys($operation), ['uuid', 'version', 'data', 'deleted'])):
            return $this->invalid(['payload' => $invalid]);
        endif;
        $uuid = $operation['uuid'] ?? '';
        $editing = $uuid !== '';
        $deleting = array_key_exists('deleted', $operation);
        if ( ! is_string($uuid) || ($editing && ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid))):
            return $this->invalid(['uuid' => $invalid]);
        endif;
        if ($deleting && ( ! $editing || $operation['deleted'] !== '1' || array_key_exists('data', $operation))):
            return $this->invalid(['payload' => $invalid]);
        endif;
        $permission = $kind . '_' . ($deleting ? 'delete' : ($editing ? 'edit' : 'add'));
        if ( ! ($acl[$permission] ?? false)):
            return $this->invalid(['payload' => lang('backend/' . $this->module . '.messages.forbidden')]);
        endif;
        if ( ! $editing && array_key_exists('version', $operation)): return $this->invalid(['payload' => $invalid]); endif;
        $original = null;
        if ($editing):
            if ( ! is_string($operation['version'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/', $operation['version'])):
                return $this->invalid(['payload' => $invalid]);
            endif;
            if ($kind === 'task'):
                $original = model(TaskModalModel::class)->getModal($uuid, $ownerColumn, $owner, $acl['notes']['show'] ?? false);
                if ( ! $original || $original->archived_at !== null): return $this->invalid(['payload' => $invalid]); endif;
                $version = self::taskVersion($original);
            else:
                $original = $this->db->query("select uuid,content from notes where uuid=? and {$ownerColumn}=? and deleted_at is null", [$uuid, $owner])->getRow();
                if ( ! $original): return $this->invalid(['payload' => $invalid]); endif;
                $version = hash('sha256', $original->content);
            endif;
            if ( ! hash_equals($version, $operation['version'])):
                return $this->invalid(['payload' => lang('backend/' . $this->module . '.messages.relatedChanged')]);
            endif;
        endif;
        if ($deleting): return ['result' => true, 'operation' => $operation]; endif;
        $data = $operation['data'] ?? null;
        if ( ! is_array($data)): return $this->invalid(['payload' => $invalid]); endif;
        if ($kind === 'task'):
            if (isset($data['uuid']) && $data['uuid'] !== ($editing ? $uuid : '')): return $this->invalid(['uuid' => $invalid]); endif;
            if ($editing): $data['uuid'] = $uuid; else: unset($data['uuid']); endif;
            $result = model(TaskModalModel::class)->validateEditorDraft($data, $original, $acl['notes'], $acl['complete'] ?? false);
        else:
            if (array_diff(array_keys($data), ['content'])): return $this->invalid(['payload' => $invalid]); endif;
            $result = model(NotesModel::class)->validatePayload($data);
            if ($result['result']): $result['posts'] = $result['data']; endif;
        endif;
        if ( ! $result['result']): return $result; endif;
        $result['operation'] = ['data' => $result['posts']];
        if ($editing):
            $identity = ['uuid' => $uuid, 'version' => $operation['version']];
            $result['operation'] += $identity;
            $result['data'] += $identity;
        endif;
        return $result;
    }

    /**
     * Salva campi, task, passi e note insieme; ogni errore annulla l'intera transazione.
     * @param array $posts Form con related JSON, identificativi e contenuti non attendibili.
     * @param string|null $admin Identità autenticata.
     * @param array $acl Permessi effettivi stabiliti dal controller.
     * @return array Esito con row e audit post-commit oppure errori dei campi/sezioni.
     */
    public function saveEditor(array $posts, ?string $admin, array $acl): array
    {
        [$module, $ownerColumn] = $this->draftContext();
        $raw = $posts['related'] ?? '';
        unset($posts['related']);
        $invalid = lang('backend/' . $this->module . '.messages.invalidData');
        if ( ! is_string($raw) || strlen($raw) > 1048576): return $this->invalid(['tasks' => $invalid]); endif;
        try {
            $related = $raw === '' ? ['task' => [], 'note' => []] : json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->invalid(['tasks' => $invalid]);
        }
        if ( ! is_array($related) || array_diff(array_keys($related), ['task', 'note'])): return $this->invalid(['tasks' => $invalid]); endif;
        $checked = $this->validateEditPayload($posts);
        $errors = $checked['errors'] ?? [];
        $prepared = [];
        foreach (['task', 'note'] as $kind):
            $items = $related[$kind] ?? [];
            if ( ! is_array($items) || ! array_is_list($items) || count($items) > 100):
                $errors[$kind . 's'] = $invalid;
                continue;
            endif;
            $seen = [];
            foreach ($items as $item):
                $uuid = is_array($item) && is_string($item['uuid'] ?? null) ? $item['uuid'] : '';
                if ( ! is_array($item) || isset($seen[$uuid])):
                    $errors[$kind . 's'] = $invalid;
                    continue;
                endif;
                if ($uuid !== ''): $seen[$uuid] = true; endif;
                $result = $this->validateOperation($item, $kind, is_string($posts['uuid'] ?? null) ? $posts['uuid'] : '', $acl);
                if ( ! $result['result']): $errors[$kind . 's'] = $this->operationError($result);
                else: $prepared[$kind][] = $result['operation']; endif;
            endforeach;
        endforeach;
        if ($errors): return $this->invalid($errors); endif;
        try {
            $this->db->transBegin();
            $this->lockDraftOwner($posts);
            $saved = parent::edit($posts);
            $changed = $saved['result'];
            $audits = [];
            if ( ! $changed && ($saved['changed'] ?? null) !== false): $this->db->transRollback(); return $saved; endif;
            foreach ($prepared as $kind => $items):
                foreach ($items as $index => $operation):
                    // Ricontrolla le versioni sotto i lock, prima della mutazione.
                    $valid = $this->validateOperation($operation, $kind, $posts['uuid'], $acl);
                    if ( ! $valid['result']):
                        $this->db->transRollback();
                        return $this->invalid([$kind . 's' => $this->operationError($valid)]);
                    endif;
                    if (isset($operation['deleted'])):
                        $model = $kind === 'task' ? model(TasksModel::class) : model(NotesModel::class);
                        $result = $model->deleteForOwner($operation['uuid'], $ownerColumn, $posts['uuid']);
                    elseif ($kind === 'task'):
                        $result = $this->persistDraftTask($operation, $ownerColumn, $posts['uuid'], $admin, $acl, $index);
                    else:
                        $data = $operation['data'];
                        if (isset($operation['uuid'])): $data['uuid'] = $operation['uuid']; endif;
                        $result = $module === 'projects'
                            ? model(NotesModel::class)->saveForProject($data, $posts['uuid'], $admin)
                            : model(NotesModel::class)->saveForApplication($data, $posts['uuid'], $admin);
                    endif;
                    if ( ! $result['result'] && ($result['changed'] ?? null) !== false):
                        $this->db->transRollback();
                        return $this->invalid([$kind . 's' => $result['message']]);
                    endif;
                    if ($result['result']):
                        $changed = true;
                        $audits[] = [
                            'action' => isset($operation['deleted'])
                                ? ($kind === 'task' ? 'SOFTDELETE_TASKS' : 'HARDDELETE_NOTES')
                                : (isset($operation['uuid']) ? 'EDIT_' : 'ADD_') . ($kind === 'task' ? 'TASKS' : 'NOTES'),
                            'uuid' => $result['uuid'] ?? $result['record']->uuid,
                            'name' => $kind === 'task' ? ($result['record']->title ?? $operation['data']['title'] ?? '') : lang('backend/' . $this->module . '.related.notes'),
                            'section' => $kind === 'task' ? 'tasks' : 'notes',
                        ];
                    endif;
                endforeach;
            endforeach;
            if ( ! $changed): $this->db->transCommit(); return $saved; endif;
            $this->db->query("update {$module} set updated_at=? where uuid=?", [date('Y-m-d H:i:s'), $posts['uuid']]);
            if ( ! $this->db->transStatus()): throw new \RuntimeException('Owner editor transaction failed.'); endif;
            $row = $this->getByUUID($posts['uuid']);
            if ( ! $row['result']): throw new \RuntimeException('Saved owner unavailable.'); endif;
            $this->db->transCommit();
            return [
                'result' => true, 'uuid' => $posts['uuid'], 'row' => $row['row'], 'relatedAudits' => $audits,
                'message' => lang('backend/' . $this->module . '.messages.editSuccess'),
            ];
        } catch (\Throwable $error) {
            $this->db->transRollback();
            $this->db->resetTransStatus();
            log_message('error', $module . ' draft: ' . $error->getMessage());
            return ['result' => false, 'message' => $error instanceof \DomainException ? $error->getMessage() : lang('backend/' . $this->module . '.messages.editError')];
        }
    }

    /** @param array $operation Operazione gia autorizzata. @param string $column Contesto server. @param string $owner UUID proprietario. @param string|null $admin Identita server. @param array $acl Permessi effettivi. @param int $index Indice validato della bozza. @return array Esito del task, nella transazione del proprietario. */
    protected function persistDraftTask(array $operation, string $column, string $owner, ?string $admin, array $acl, int $index): array
    {
        return model(TaskModalModel::class)->saveModal($operation['data'], $column, $owner, $admin, $acl['complete'], $acl['notes']);
    }

    /**
     * Determina tabelle e colonne solo dal modulo del model, mai dal payload.
     * @return array{string,string} Tabella del proprietario e colonna dei figli.
     */
    private function draftContext(): array
    {
        return match ($this->module) {
            'projects' => ['projects', 'project_uuid'],
            'applications' => ['applications', 'application_uuid'],
            default => throw new \LogicException('Unsupported draft owner.'),
        };
    }

    /**
     * Blocca il proprietario prima del salvataggio dei campi e dei figli.
     * @param array $posts Campi parentali già validati.
     * @return void I lock restano nella transazione esterna.
     */
    abstract protected function lockDraftOwner(array $posts): void;

    /** @param array $result Operazione fallita. @return string Errori validati della sezione collegata. */
    private function operationError(array $result): string
    {
        return implode(' ', array_values($result['errors'] ?? ['error' => $result['message']]));
    }

    /** @param array $errors Errori già controllati. @return array Risposta standard del form. */
    private function invalid(array $errors): array
    {
        return ['result' => false, 'errors' => $errors, 'message' => lang('backend/' . $this->module . '.messages.validationErrors')];
    }
}
