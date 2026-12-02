<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Conteggio e cover delle immagini per le sole righe della pagina corrente, senza query per riga. */
class ListImages
{
    /** @param string $entity Entita fissata dal codice. @return void Rifiuta tabelle e percorsi arbitrari. */
    private static function checkEntity(string $entity): void
    {
        if (! in_array($entity, ['tasks','projects','applications'], true)): throw new \InvalidArgumentException('Invalid list image entity.'); endif;
    }

    /**
     * @param object[] $records Record gia selezionati dal modello autorizzato.
     * @param BaseConnection $db Connessione del modello chiamante.
     * @param string $entity Entita interna, indipendente dai parametri del form.
     * @return void Aggiunge image_count e cover_filename con una sola query aggregata.
     */
    public static function attach(array $records, BaseConnection $db, string $entity = 'tasks'): void
    {
        self::checkEntity($entity);
        $owners = [];
        foreach ($records as $record): $record->cover_filename = null; $record->image_count = 0; $owners[$record->uuid] = $record; endforeach;
        if ($owners === []): return; endif;
        $marks = implode(',', array_fill(0, count($owners), '?'));
        $images = $db->query("select summary.entity_uuid, summary.image_count, cover.filename from
            (select entity_uuid, count(*) as image_count, max(case when is_cover=1 then id end) as cover_id
             from images where entity=? and entity_uuid in ({$marks}) group by entity_uuid) summary
            left join images cover on cover.id=summary.cover_id", [$entity,...array_keys($owners)])->getResult();
        foreach ($images as $image):
            $owners[$image->entity_uuid]->image_count = (int) $image->image_count;
            $owners[$image->entity_uuid]->cover_filename = $image->filename;
        endforeach;
    }

    /** @param object $record UUID e nome cover letti dal database. @param string $entity Entita server. @return string|null Variante locale disponibile o null se non esiste una cover valida. */
    public static function url(object $record, string $entity = 'tasks'): ?string
    {
        self::checkEntity($entity);
        $filename = $record->cover_filename ?? '';
        if (! is_string($filename) || ! preg_match('/^[A-Za-z0-9_()-]+\.[A-Za-z]{3,4}$/D', $filename)
            || ! preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $record->uuid)): return null; endif;
        foreach (['small','medium','large'] as $size):
            $path = 'images/backend/' . $entity . '/' . $record->uuid . '/' . $size . '/' . $filename;
            if (is_file(FCPATH . $path)): return base_url($path); endif;
        endforeach;
        return null;
    }
}
