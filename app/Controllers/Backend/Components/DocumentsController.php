<?php declare(strict_types = 1);

namespace App\Controllers\Backend\Components;

use App\Controllers\Backend\BackendController;
use App\Libraries\Documents\DocumentValidationException;
use App\Models\Backend\Components\DocumentsModel;
use CodeIgniter\HTTP\ResponseInterface;

class DocumentsController extends BackendController
{
    protected function documents(): DocumentsModel
    {
        return model(DocumentsModel::class);
    }

    private function owner(?string $scope = null): array
    {
        $posts = $this->request->getPost();
        if ($scope === 'account'):
            if ($this->currentAdmin === null): throw new \DomainException('Document access denied.'); endif;
            $posts['entity'] = 'admins'; $posts['uuid'] = (string) $this->currentAdmin->uuid;
        endif;
        if (! $this->request->isAJAX() || ! $this->request->is('post') || ! is_string($posts['entity'] ?? null) || ! is_string($posts['uuid'] ?? null)):
            throw new \InvalidArgumentException('Invalid request.');
        endif;
        return [$posts['entity'], $posts['uuid']];
    }

    private function listing(string $entity, string $uuid, ?string $scope = null): array
    {
        $model = $this->documents();
        $documents = $model->forOwner($entity, $uuid, $this->currentAdmin);
        $canDelete = false;
        try { $model->authorize($entity, $uuid, $this->currentAdmin, 'delete'); $canDelete = true; }
        catch (\DomainException) { }
        return ['result'=>true, 'count'=>count($documents), 'output'=>view('backend/components/documents/listPartial', ['documents'=>$documents, 'documentEntity'=>$entity, 'documentUuid'=>$uuid, 'canDeleteDocuments'=>$canDelete, 'documentDownloadUrl'=>$scope === 'account' ? base_url('backend/account/documents/download') : null], ['saveData'=>false])];
    }

    private function failure(\Throwable $error): ResponseInterface
    {
        if ($error instanceof DocumentValidationException):
            return $this->jsonResponse(['result'=>false, 'documentErrors'=>$error->errors, 'message'=>lang('backend/components/documents.errors.validation')]);
        endif;
        if ($error instanceof \DomainException):
            return $this->jsonResponse(['result'=>false, 'message'=>lang('backend/global.errors.err403')], 403);
        endif;
        if ($error instanceof \InvalidArgumentException):
            return $this->jsonResponse(['result'=>false, 'message'=>lang('backend/components/documents.errors.request')], 400);
        endif;
        log_message('error', 'Documents: ' . $error->getMessage());
        return $this->jsonResponse(['result'=>false, 'message'=>lang('backend/components/documents.errors.operation')], 500);
    }

    public function showList(?string $scope = null): ResponseInterface
    {
        try {
            [$entity, $uuid] = $this->owner($scope);
            return $this->jsonResponse($this->listing($entity, $uuid, $scope));
        } catch (\Throwable $error) { return $this->failure($error); }
    }

    public function saveDocuments(?string $scope = null): ResponseInterface
    {
        try {
            [$entity, $uuid] = $this->owner($scope);
            $files = $this->request->getFileMultiple('documents') ?? [];
            $files = array_filter($files, static fn ($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE);
            if ($files === []): throw new DocumentValidationException(['documents'=>lang('backend/components/documents.errors.required')]); endif;
            $this->documents()->saveDocuments($entity, $uuid, $files, $this->currentAdmin);
            return $this->jsonResponse($this->listing($entity, $uuid, $scope) + ['message'=>lang('backend/components/documents.messages.saved')]);
        } catch (\Throwable $error) { return $this->failure($error); }
    }

    public function deleteDocument(?string $scope = null): ResponseInterface
    {
        try {
            [$entity, $uuid] = $this->owner($scope);
            $id = $this->request->getPost('id');
            if (! is_string($id) || ! ctype_digit($id) || (int) $id <= 0): throw new \InvalidArgumentException('Invalid document.'); endif;
            $cleaned = $this->documents()->deleteDocument($entity, $uuid, (int) $id, $this->currentAdmin);
            return $this->jsonResponse($this->listing($entity, $uuid, $scope) + ['cleanup'=>$cleaned, 'message'=>lang('backend/components/documents.messages.deleted') . ($cleaned ? '' : ' ' . lang('backend/components/documents.errors.cleanup'))]);
        } catch (\Throwable $error) { return $this->failure($error); }
    }

    public function downloadCurrent(string $id): ResponseInterface
    {
        return $this->download('admins', (string) ($this->currentAdmin->uuid ?? ''), $id);
    }

    public function download(string $entity, string $uuid, string $id): ResponseInterface
    {
        try {
            if (! ctype_digit($id) || (int) $id <= 0): throw new \InvalidArgumentException('Invalid document.'); endif;
            $document = $this->documents()->downloadDocument($entity, $uuid, (int) $id, $this->currentAdmin);
            return $this->response->download($document['path'], null)->setFileName($document['original_name'])
                ->setHeader('X-Content-Type-Options', 'nosniff');
        } catch (\DomainException | \InvalidArgumentException) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }
}
