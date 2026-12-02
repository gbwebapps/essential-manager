<?php declare(strict_types=1);

namespace Modules\Backend\Tasks\Libraries;

use App\Libraries\Backend\AuthorizationClass;
use Modules\Backend\Tasks\Models\TasksModel;

/** Decisioni comuni per lettura e modifica delle immagini; il proprietario proviene sempre dal database. */
class TaskImageAccess
{
    /** @param object|null $admin Identita autenticata. @param object $task Record del task con il proprietario. @return bool Stessi permessi della scheda Tasks/Studio. */
    public static function canRead(?object $admin, object $task): bool
    {
        if (!AuthorizationClass::allows($admin,'tasks_show') && !AuthorizationClass::allows($admin,'tasks_edit')): return false; endif;
        [$column] = TasksModel::ownerContext($task);
        if ($column === 'is_studio'): return AuthorizationClass::allows($admin,'studio_show'); endif;
        $prefix = $column === 'application_uuid' ? 'applications' : 'projects';
        return AuthorizationClass::allows($admin,$prefix.'_show_all') || AuthorizationClass::allows($admin,$prefix.'_show') || AuthorizationClass::allows($admin,$prefix.'_edit');
    }

    /** @param object|null $admin Identita autenticata. @param object $task Record completo, incluso stato del proprietario. @return bool Modifica limitata a task e proprietario attivi. */
    public static function canEdit(?object $admin, object $task): bool
    {
        return self::canRead($admin,$task) && AuthorizationClass::allows($admin,'tasks_edit')
            && $task->deleted_at === null && $task->archived_at === null && ($task->owner_deleted_at ?? null) === null;
    }
}
