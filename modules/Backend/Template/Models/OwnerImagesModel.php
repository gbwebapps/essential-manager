<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Models;

use App\Models\Backend\BackendModel;
use App\Models\Backend\Components\UploadPreviewModel;
use Modules\Backend\Template\Libraries\OwnerImageAccess;

/** Salvataggio autonomo dello Show; non modifica campi o bozze dei dati collegati. */
class OwnerImagesModel extends BackendModel
{
    use OwnerImagePersistence;

    /**
     * @param string $entity Entita fissata dal controller di rotta, mai dal form.
     * @param array $posts Parametri nascosti non attendibili.
     * @param array $images File originali della richiesta.
     * @param object $admin Identita autenticata.
     * @return array Contratto nativo UploadPreview, con errori delle immagini separati.
     */
    public function saveStandalone(string $entity, array $posts, array $images, object $admin): array
    {
        OwnerImageAccess::checkEntity($entity);
        $this->module = $entity;
        $native = model(UploadPreviewModel::class);
        $rules = $native->uploadPreviewHiddenRules();
        $rules['entity']['rules'] = ['required','in_list[' . $entity . ']'];
        $rules['context']['rules'] = ['required','in_list[edit]'];
        $validator = service('validation')->reset()->setRules($rules);
        if (! $validator->run($posts) || array_diff(array_keys($posts), ['uuid','entity','context'])):
            $errors = $validator->getErrors() ?: [lang('backend/' . $entity . '.messages.invalidData')];
            return ['result'=>false,'message'=>ui_message('backend/components/uploadPreview.messages.validationToastErrors', [implode('<br>',array_map('esc', $errors))], lang('backend/components/uploadPreview.messages.validationToastErrors'))];
        endif;
        $uuid = strtolower($posts['uuid']);
        $row = OwnerImageAccess::record($entity, $uuid, $this->db);
        if (! $row || ! OwnerImageAccess::canEdit($admin, $entity, $row)):
            return ['result'=>false,'message'=>lang('backend/global.errors.err403')];
        endif;
        $this->withImages($images);
        if ($this->pendingImages === []): return ['result'=>false,'message'=>lang('backend/components/uploadPreview.messages.imagesRequired')]; endif;
        $errors = $this->imageErrors();
        if ($errors !== []): $this->pendingImages = []; return ['result'=>false,'imagesErrors'=>$errors,'message'=>lang('backend/components/uploadPreview.messages.validationErrors')]; endif;
        $saved = $this->persistImages($uuid, function () use ($entity, $uuid, $admin): array {
            $locked = OwnerImageAccess::lock($this->db, $entity, $uuid);
            return $locked && OwnerImageAccess::canEdit($admin, $entity, $locked)
                ? ['result'=>false,'changed'=>false]
                : ['result'=>false,'message'=>lang('backend/global.errors.err403')];
        });
        if (! $saved['result']): return $saved; endif;
        log_admin_activity('SAVE_IMAGES', $entity, 'Salvataggio immagini.', $admin);
        return ['result'=>true,'message'=>lang('backend/components/uploadPreview.messages.saveImagesSuccess')];
    }
}
