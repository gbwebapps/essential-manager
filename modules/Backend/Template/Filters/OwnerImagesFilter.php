<?php declare(strict_types = 1);

namespace Modules\Backend\Template\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Backend\Template\Libraries\OwnerImageAccess;

/** Applica a GalleryOne i permessi specifici di Projects e Applications. */
class OwnerImagesFilter implements FilterInterface
{
    /** @param RequestInterface $request Richiesta del componente. @param array|null $arguments Non usati. @return ResponseInterface|null Rifiuto JSON oppure prosecuzione del componente nativo. */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest): return null; endif;
        $entity = $request->getPost('entity');
        if (! is_string($entity) || ! in_array(strtolower(trim($entity)), ['projects','applications'], true)): return null; endif;
        $uuid = $request->getPost('uuid');
        $allowed = in_array($entity, ['projects','applications'], true) && is_string($uuid)
            && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid) === 1;
        if ($allowed):
            $row = OwnerImageAccess::record($entity, $uuid);
            $admin = service('authorization')->currentAdmin();
            $readOnly = basename($request->getUri()->getPath()) === 'showGallery';
            $allowed = $row && ($readOnly ? OwnerImageAccess::canRead($admin, $entity, $row) : OwnerImageAccess::canEdit($admin, $entity, $row));
        endif;
        if ($allowed): return null; endif;
        return service('response')->setStatusCode(403)->setJSON(['result'=>false,'message'=>lang('backend/global.errors.err403')]);
    }

    /** @param RequestInterface $request Richiesta. @param ResponseInterface $response Risposta. @param array|null $arguments Non usati. @return void */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
