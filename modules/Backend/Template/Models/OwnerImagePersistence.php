<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Models;

use CodeIgniter\HTTP\Files\UploadedFile;
use Modules\Backend\Template\Libraries\ImageTransaction;
use Modules\Backend\Template\Libraries\OwnerImageAccess;

/** Coda della sola richiesta: validazione nativa e salvataggio atomico di immagini e proprietario. */
trait OwnerImagePersistence
{
    private array $pendingImages = [];

    /** @param array $images File della richiesta, senza reindicizzare gli ID anteprima. @return self Model pronto per il salvataggio. */
    public function withImages(array $images): self
    {
        $this->pendingImages = array_filter($images, static fn ($file): bool => ! $file instanceof UploadedFile || $file->getError() !== UPLOAD_ERR_NO_FILE);
        return $this;
    }

    /** @return array Errori checkImages indicizzati per anteprima; nessuna scrittura. */
    private function imageErrors(): array
    {
        $files = [];
        $errors = [];
        foreach ($this->pendingImages as $key => $file):
            if (! $file instanceof UploadedFile): $errors['images'] = lang('backend/' . $this->module . '.messages.invalidData');
            else: $files[$key] = $file; endif;
        endforeach;
        $validator = service('validation')->reset()->setRules(['images'=>['rules'=>['permit_empty','checkImages']]]);
        $validator->run(['images'=>$files]);
        return $errors + $validator->getErrors();
    }

    /** @param string|null $uuid UUID esistente, null in Add. @param callable $persist Salvataggio autorizzato del form. @param callable|null $additional Upload dei figli nello stesso registro di rollback. @return array Esito atomico, incluso il caso di sole immagini modificate. */
    protected function persistImages(?string $uuid, callable $persist, ?callable $additional = null): array
    {
        OwnerImageAccess::checkEntity($this->module);
        $uuid = $uuid === null ? null : strtolower($uuid);
        try {
            return (new ImageTransaction($this->db))->save(
                $this->module, $this->pendingImages, $uuid, $persist,
                fn (array $files, string $entity, string $owner) => $this->getUploadService()->doUpload($files, $entity, $owner),
                fn (array $names, string $owner, string $entity, string $context): bool => $this->insertImages($names, $owner, $entity, $context),
                function (string $owner): array {
                    $this->db->query("update {$this->module} set updated_at=? where uuid=?", [date('Y-m-d H:i:s'),$owner]);
                    $row = OwnerImageAccess::record($this->module, $owner, $this->db);
                    if (! $row): throw new \RuntimeException('Saved image owner unavailable.'); endif;
                    return ['result'=>true,'changed'=>true,'uuid'=>$owner,'row'=>$row,'message'=>lang('backend/' . $this->module . '.messages.editSuccess')];
                },
                $additional
            );
        } finally { $this->pendingImages = []; }
    }
}
