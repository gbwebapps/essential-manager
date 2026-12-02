<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use Modules\Backend\Template\Libraries\NavigationClass;

/** Azioni operative dei task nei soli pannelli Projects/Applications, con contesto fissato dal server. */
trait OwnerTaskActions
{
    /** @return ResponseInterface Seleziona il corrente delle attività, separato da Studio. */
    public function setCurrentTask(): ResponseInterface { return $this->ownerTaskAction(false); }

    /** @return ResponseInterface Archivia il task e aggiorna la lista nella stessa risposta. */
    public function archiveTask(): ResponseInterface { return $this->ownerTaskAction(true); }

    /** @return string|null UUID personale da una sola fonte, mai dal browser. */
    private function ownerCurrentTaskUuid(): ?string
    {
        return $this->tasksModel->getCurrent((string) $this->currentAdmin->uuid, false)?->uuid;
    }

    /** @param bool $archive Azione interna. @return ResponseInterface Esito e righe autorizzate senza richieste aggiuntive. */
    private function ownerTaskAction(bool $archive): ResponseInterface
    {
        $module = $this->data['entity'];
        [$owner, $column, $views] = match ($module) {
            'projects' => ['project', 'project_uuid', \Modules\Backend\Projects\Config\Views::class],
            'applications' => ['application', 'application_uuid', \Modules\Backend\Applications\Config\Views::class],
            default => throw new \LogicException('Invalid task action owner.'),
        };
        $access = $module === 'projects' ? $this->allowsProjectContext() : $this->allowsApplicationContext();
        if (! $access || ! $this->allows('tasks_show') || ! $this->allows($archive ? 'tasks_archive' : 'tasks_set_current')): return $this->forbidden(); endif;
        $posts = $this->request->getPost();
        $rule = $this->tasksModel->delValidationRules()['uuid'];
        $rules = ['uuid'=>$rule, $column=>$rule, 'version'=>['rules'=>['required','string','regex_match[/^[a-f0-9]{64}$/]']], 'context'=>['rules'=>['required','string','in_list[edit,show]']]];
        if (array_diff(array_keys($posts), array_keys($rules))): return $this->jsonResponse(['result'=>false,'message'=>lang('backend/tasks.messages.invalidData')]); endif;
        if (! $this->validateData($posts, $rules)): return $this->validationResponse('action'); endif;
        if ($posts['context'] === 'edit' && ! $this->allows($module . '_edit')): return $this->forbidden(); endif;
        $entity = $module === 'projects' ? $this->projectOr404($posts[$column]) : $this->applicationOr404($posts[$column]);
        $result = $archive
            ? $this->tasksModel->changeArchive($posts['uuid'], true, [$column,$entity->uuid], $posts['version'])
            : $this->tasksModel->setCurrent($posts['uuid'], (string) $this->currentAdmin->uuid, false, [$column,$entity->uuid], $posts['version']);
        if (! $result['result']): return $this->jsonResponse($result); endif;
        $this->audit($archive ? 'ARCHIVE_TASKS' : 'CURRENT_TASKS', $posts['uuid'], $result['record']->title, 'tasks');
        $items = $module === 'projects' ? $this->tasksModel->getForProject($entity->uuid, $this->allows('notes_show')) : $this->tasksModel->getForApplication($entity->uuid, $this->allows('notes_show'));
        $editing = $posts['context'] === 'edit';
        $current = $this->ownerCurrentTaskUuid();
        return $this->jsonResponse([
            'result'=>true,'uuid'=>$posts['uuid'],'archived'=>$archive,'message'=>$result['message'],
            'currentTaskUuid'=>$current,'navigationCounts'=>NavigationClass::counts($this->currentAdmin),
            'output'=>view($views::RELATED_ITEMS_PARTIAL, [
                'relatedKind'=>'task','relatedItems'=>$items,'related'.ucfirst($owner)=>$entity,
                'relatedDraft'=>$editing,$owner.'EditDraft'=>$editing,'draftSeed'=>$editing,
                'relatedReadOnly'=>false,'currentAdmin'=>$this->currentAdmin,'currentTaskUuid'=>$current,
            ], ['saveData'=>false]),
        ]);
    }
}
