<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use Modules\SocialWelfare\Services\DocumentVaultService;
use Throwable;

class Documents extends BaseSwController
{
    public function upload(): ResponseInterface
    {
        $file = $this->request->getFile('document');
        $entityType = (string) $this->request->getPost('entity_type');
        $entityId = (int) $this->request->getPost('entity_id');
        $documentType = trim((string) ($this->request->getPost('document_type') ?: 'other'));

        if ($file === null || $entityId <= 0) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'File and target record are required.']);
        }

        try {
            $doc = (new DocumentVaultService())->store($file, $entityType, $entityId, $documentType, $this->currentUserId());
            return $this->response->setJSON(['success' => true, 'document' => $doc]);
        } catch (Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function download(int $id): ResponseInterface
    {
        $inline = $this->request->getGet('inline') === '1';
        return (new DocumentVaultService())->streamDownload($id, $this->response, $inline);
    }

    public function delete(int $id): ResponseInterface
    {
        $deleted = (new DocumentVaultService())->deleteDocument($id);
        return $this->response->setJSON(['success' => $deleted]);
    }
}
