<?php declare(strict_types = 1);

namespace Modules\Backend\Tasks\Filters;

use Modules\Backend\Tasks\Libraries\TaskImageAccess;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Backend\Tasks\Models\TasksModel;

/** Protegge GalleryOne con gli stessi permessi e proprietari dei task globali e Studio. */
class TaskImagesFilter implements FilterInterface
{
    /**
     * @param RequestInterface $request Richiesta al componente condiviso.
     * @param array|null $arguments Non utilizzati; entity e proprietario sono controllati sul server.
     * @return ResponseInterface|null 403 per risorse non autorizzate, null per continuare il componente nativo.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest): return null; endif;
        $entity = $request->getPost('entity');
        if (! is_string($entity) || strtolower(trim($entity)) !== 'tasks'): return null; endif;
        $admin = service('authorization')->currentAdmin();
        $uuid = $request->getPost('uuid');
        $allowed = $entity === 'tasks' && is_string($uuid)
            && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) === 1;
        if ($allowed):
            $record = model(TasksModel::class)->getByUUID($uuid);
            $task = $record['row'] ?? null;
            $readOnly = basename($request->getUri()->getPath()) === 'showGallery';
            $allowed = $record['result'] && $task !== null
                && ($readOnly ? TaskImageAccess::canRead($admin, $task) : TaskImageAccess::canEdit($admin, $task));
        endif;
        if ($allowed): return null; endif;
        return service('response')->setStatusCode(403)->setJSON(['result'=>false,'message'=>lang('backend/global.errors.err403')]);
    }

    /** @param RequestInterface $request Richiesta. @param ResponseInterface $response Risposta. @param array|null $arguments Non utilizzati. @return void */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
