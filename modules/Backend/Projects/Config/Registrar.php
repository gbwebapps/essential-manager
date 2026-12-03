<?php declare(strict_types = 1);

namespace Modules\Backend\Projects\Config;

/** Collega permessi e rotte del modulo alle configurazioni comuni di Essential. */
class Registrar
{
    public static function Menu(): array
    {
        return [
            'bottomLeft' => [
                ['label' => lang('backend/permissions.projects.title'), 'route' => 'backend/projects/showAll', 'icon' => '<i class="fa-solid fa-folder-open"></i>', 'controller' => 'projects', 'permission' => 'projects_show_all'],
            ],
        ];
    }

    public static function Permissions(): array
    {
        return [
            'permissionProviders' => [static fn (): array => require __DIR__ . '/Permissions.php'],
        ];
    }

    /** Documenti del progetto, indipendenti dagli allegati dei suoi task. */
    public static function Documents(): array
    {
        return ['owners'=>['projects'=>\Modules\Backend\Projects\Libraries\ProjectDocumentsOwner::class]];
    }

    public static function Routing(): array
    {
        return ['routeFiles' => [__DIR__ . '/Routes.php']];
    }
}
