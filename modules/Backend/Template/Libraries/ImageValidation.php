<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/** Applica checkImages anche alle bozze dei modali, senza scrivere file o record. */
class ImageValidation
{
    /** @param array $images File non attendibili con chiavi anteprima originali. @return array Errori nativi indicizzati; i placeholder senza file vengono ignorati. */
    public static function errors(array $images): array
    {
        $files = []; $errors = [];
        foreach ($images as $key => $file):
            if (! $file instanceof UploadedFile): $errors['images'] = lang('backend/components/uploadPreview.messages.validationErrors');
            elseif ($file->getError() !== UPLOAD_ERR_NO_FILE): $files[$key] = $file; endif;
        endforeach;
        $validator = service('validation')->reset()->setRules(['images'=>['rules'=>['permit_empty','checkImages']]]);
        $validator->run(['images'=>$files]);
        return $errors + $validator->getErrors();
    }
}
