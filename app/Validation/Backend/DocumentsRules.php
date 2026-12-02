<?php declare(strict_types = 1);

namespace App\Validation\Backend;

use App\Libraries\Documents\DocumentValidator;
use App\Libraries\Documents\DocumentValidationException;

class DocumentsRules
{
    /** Compatibilità con i selettori error_* dei form CRUD nativi. */
    public static function formErrors(array $errors): array
    {
        $result = [];
        foreach ($errors as $field => $message):
            $result[str_starts_with($field, 'documents.') ? str_replace('.', '_', $field) : $field] = $message;
        endforeach;
        return $result;
    }

    /** Gli errori sono associati ai singoli file, come in checkImages. */
    public function checkDocuments($files): bool
    {
        try {
            if (! is_array($files)): throw new DocumentValidationException(['documents'=>lang('backend/components/documents.errors.upload')]); endif;
            (new DocumentValidator())->validate($files);
        } catch (DocumentValidationException $error) {
            foreach ($error->errors as $field => $message): service('validation')->setError($field, $message); endforeach;
        }
        return true;
    }
}
