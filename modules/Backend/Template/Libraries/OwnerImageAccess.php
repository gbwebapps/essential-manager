<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Libraries;

use App\Libraries\Backend\AuthorizationClass;
use CodeIgniter\Database\BaseConnection;

/** Controlli delle immagini dei proprietari, indipendenti dai permessi sui task figli. */
class OwnerImageAccess
{
    /** @param string $entity Entita interna. @return void Rifiuta tabelle arbitrarie. */
    public static function checkEntity(string $entity): void
    {
        if (! in_array($entity, ['projects','applications'], true)): throw new \InvalidArgumentException('Invalid owner image entity.'); endif;
    }

    /** @param string $entity Entita interna. @param string $uuid UUID validato. @param BaseConnection|null $db Connessione della transazione. @return object|null Record con stato del progetto origine. */
    public static function record(string $entity, string $uuid, ?BaseConnection $db = null): ?object
    {
        self::checkEntity($entity);
        $db ??= db_connect();
        return $entity === 'projects'
            ? $db->query('select * from projects where uuid=?', [$uuid])->getRow()
            : $db->query('select applications.*, projects.deleted_at as project_deleted_at from applications join projects on projects.uuid=applications.project_uuid where applications.uuid=?', [$uuid])->getRow();
    }

    /** @param object $admin Identita autenticata. @param string $entity Entita interna. @param object $owner Record server. @return bool Permesso di lettura del proprietario. */
    public static function canRead(object $admin, string $entity, object $owner): bool
    {
        self::checkEntity($entity);
        return AuthorizationClass::allows($admin, $entity . '_show') || AuthorizationClass::allows($admin, $entity . '_edit');
    }

    /** @param object $admin Identita autenticata. @param string $entity Entita interna. @param object $owner Record server. @return bool Modifica consentita solo su proprietari attivi. */
    public static function canEdit(object $admin, string $entity, object $owner): bool
    {
        self::checkEntity($entity);
        return AuthorizationClass::allows($admin, $entity . '_edit')
            && $owner->deleted_at === null && ($owner->project_deleted_at ?? null) === null;
    }

    /** @param BaseConnection $db Connessione della transazione. @param string $entity Entita interna. @param string $uuid UUID validato. @return object|null Blocca progetto prima dell'applicazione e rilegge lo stato. */
    public static function lock(BaseConnection $db, string $entity, string $uuid): ?object
    {
        $before = self::record($entity, $uuid, $db);
        if (! $before): return null; endif;
        if ($entity === 'applications'):
            $db->query('select uuid from projects where uuid=? for update', [$before->project_uuid]);
        endif;
        $db->query("select uuid from {$entity} where uuid=? for update", [$uuid]);
        $locked = self::record($entity, $uuid, $db);
        return $entity === 'applications' && $locked?->project_uuid !== $before->project_uuid ? null : $locked;
    }
}
