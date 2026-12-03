<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Config;

/** Collega permessi e rotte del modulo alle configurazioni comuni di Essential. */
class Registrar
{
    public static function Menu(): array
    {
        return [
            'bottomLeft' => [
                ['label' => lang('backend/permissions.tasks.title'), 'route' => 'backend/tasks/showAll', 'icon' => '<i class="fa-solid fa-list-check"></i>', 'controller' => 'tasks', 'permission' => 'tasks_show_all'],
            ],
        ];
    }

    public static function Permissions(): array
    {
        return [
            'permissionProviders' => [static fn (): array => require __DIR__ . '/Permissions.php'],
        ];
    }

    /** @return array Controlli del dominio Tasks applicati alle sole richieste immagini dei task. */
    public static function Filters(): array
    {
        return [
            'aliases'=>['taskImages'=>\Modules\Backend\Tasks\Filters\TaskImagesFilter::class],
            'filters'=>['taskImages'=>['before'=>['backend/galleryOne/*']]],
        ];
    }

    /** Documenti dei soli task di progetto/applicazione, separati dallo Studio. */
    public static function Documents(): array
    {
        return ['owners'=>['tasks'=>\Modules\Backend\Tasks\Libraries\TaskDocumentsOwner::class]];
    }

    public static function Routing(): array
    {
        return ['routeFiles' => [__DIR__ . '/Routes.php']];
    }
}
