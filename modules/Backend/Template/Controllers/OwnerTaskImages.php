<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Controllers;

/** Integrazione immagini dei modali task, nel contesto server di Projects o Applications. */
trait OwnerTaskImages
{
    /** @param array $result Esito dei campi. @param string $kind Tipo interno. @return array Errori checkImages aggregati senza scritture, conservando gli ID anteprima. */
    private function withTaskImageErrors(array $result, string $kind): array
    {
        if ($kind !== 'task'): return $result; endif;
        $errors = \Modules\Backend\Template\Libraries\ImageValidation::errors($this->request->getFileMultiple('images') ?? []);
        if ($errors !== []): $result['result'] = false; $result['errors'] = ($result['errors'] ?? []) + $errors; endif;
        return $result;
    }

    /** @param object $record Task gia autorizzato nel proprietario. @return object Record con galleria nativa, mai immagini di altri proprietari. */
    private function withTaskGallery(object $record): object
    {
        $writable = \Modules\Backend\Tasks\Libraries\TaskImageAccess::canEdit($this->currentAdmin, $record);
        $images = model(\App\Models\Backend\Components\GalleryOneModel::class)->getImages(['entity'=>'tasks','uuid'=>$record->uuid]);
        $record->imagesWritable = $writable;
        $record->imagesOutput = view('backend/components/galleryOne/galleryOneView', ['images'=>$images,'entity'=>'tasks','uuid'=>$record->uuid,'context'=>$writable ? 'edit' : 'show'], ['saveData'=>false]);
        return $record;
    }

    /** Modello dei file del modale, specializzabile dal modulo proprietario. */
    protected function taskFileModel(): \Modules\Backend\Tasks\Models\TaskImagesModel
    {
        return model(\Modules\Backend\Tasks\Models\TaskImagesModel::class);
    }

    /** @param array $posts Task del modale. @param string $owner Proprietario validato. @return array Salvataggio autonomo del task e delle immagini per Show/ShowAll. */
    private function saveTaskWithImages(array $posts, string $owner): array
    {
        [$column, $context] = match ($this->data['entity']) {
            'projects' => ['project_uuid','project:'],
            'applications' => ['application_uuid','application:'],
            default => throw new \LogicException('Invalid task image owner.'),
        };
        $original = null;
        if (($posts['uuid'] ?? '') !== ''):
            $original = model(\Modules\Backend\Tasks\Models\TaskModalModel::class)->getModal($posts['uuid'], $column, $owner, $this->allows('notes_show'));
            if (! $original): return ['result'=>false,'message'=>lang('backend/tasks.messages.notFound')]; endif;
        else: unset($posts['uuid']); endif;
        $posts['context'] = $context . $owner;
        return $this->taskFileModel()->withImages(array_filter($this->request->getFileMultiple('images') ?? [], static fn ($file): bool => ! $file instanceof \CodeIgniter\HTTP\Files\UploadedFile || $file->getError() !== UPLOAD_ERR_NO_FILE))->saveForm(
            $posts, $original, $this->currentAdmin->uuid ?? null, $this->allows('tasks_complete'), $this->taskNotePermissions()
        );
    }

}
