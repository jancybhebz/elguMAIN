<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\LibraryArchiveModel;
use App\Services\Legislative\LibraryArchiveDocumentService;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class LibraryArchiveController extends BaseLegisController
{
    public const DOCUMENT_TYPES = ['Ordinance', 'Resolution', 'Executive Order', 'Minutes', 'Committee Report', 'Other'];

    public function index(): string
    {
        // DataTables and the upload progress indicator update inline style attributes.
        // Keep this exception scoped to the Library page; scripts still require a nonce.
        $this->response->getCSP()->addStyleSrcAttr('unsafe-inline');

        return $this->renderLegis('legislative/library/index', [
            'title' => 'Library Archives',
            'documentTypes' => self::DOCUMENT_TYPES,
            'canManageLibrary' => $this->canManageLibrary(),
        ]);
    }

    public function dataTable(): ResponseInterface
    {
        $request = $this->request->getGet();
        $order = $request['order'][0] ?? [];
        $result = (new LibraryArchiveModel())->dataTable(
            max(0, (int) ($request['start'] ?? 0)),
            min(100, max(10, (int) ($request['length'] ?? 25))),
            trim((string) ($request['search']['value'] ?? '')),
            (int) ($order['column'] ?? 3),
            (string) ($order['dir'] ?? 'DESC')
        );
        return $this->response->setJSON([
            'draw' => (int) ($request['draw'] ?? 0),
            'recordsTotal' => $result['total'],
            'recordsFiltered' => $result['filtered'],
            'data' => $result['rows'],
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $entry = (new LibraryArchiveModel())->activeEntry($id);
        if ($entry === null) return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Library entry not found.']);
        return $this->response->setJSON(['success' => true, 'entry' => $entry]);
    }

    public function processUpload(): ResponseInterface
    {
        // Office conversion and OCR run inline for this request and can exceed PHP's
        // default 30-second execution limit on large or scanned documents.
        @set_time_limit(300);

        try {
            $file = $this->request->getFile('document');
            if ($file === null) throw new \InvalidArgumentException('Choose a document to upload.');
            $result = (new LibraryArchiveDocumentService())->process($file, $this->currentUserId());
            return $this->response->setJSON(['success' => true] + $result + $this->csrfPayload());
        } catch (Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $e->getMessage()] + $this->csrfPayload());
        }
    }

    public function store(): ResponseInterface
    {
        return $this->saveEntry(null);
    }

    public function update(int $id): ResponseInterface
    {
        return $this->saveEntry($id);
    }

    public function delete(int $id): ResponseInterface
    {
        $model = new LibraryArchiveModel();
        $entry = $model->activeEntry($id);
        if ($entry === null) return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Library entry not found.'] + $this->csrfPayload());
        $model->update($id, ['updated_by' => $this->currentUserId()]);
        if (! $model->delete($id)) return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'The entry could not be archived.'] + $this->csrfPayload());
        return $this->response->setJSON(['success' => true, 'message' => 'Library entry moved to the archive.'] + $this->csrfPayload());
    }

    public function pdf(int $id): ResponseInterface
    {
        $entry = (new LibraryArchiveModel())->activeEntry($id);
        if ($entry === null) return $this->response->setStatusCode(404)->setBody('Library entry not found.');
        $path = realpath(WRITEPATH . (string) $entry['pdf_path']);
        $base = realpath(WRITEPATH . 'legislative-library' . DIRECTORY_SEPARATOR . 'files');
        if ($path === false || $base === false || ! str_starts_with($path, $base . DIRECTORY_SEPARATOR) || ! is_file($path)) {
            return $this->response->setStatusCode(404)->setBody('Archived PDF not found.');
        }
        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $entry['archive_no'] . '.pdf"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    private function saveEntry(?int $id): ResponseInterface
    {
        $model = new LibraryArchiveModel();
        $existing = $id === null ? null : $model->activeEntry($id);
        if ($id !== null && $existing === null) return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Library entry not found.']);

        $type = trim((string) $this->request->getPost('document_type'));
        $title = trim((string) $this->request->getPost('title'));
        $text = trim((string) $this->request->getPost('fulltext_body'));
        if (! in_array($type, self::DOCUMENT_TYPES, true)) return $this->jsonError('Choose a valid document type.');
        if ($title === '' || mb_strlen($title) > 255) return $this->jsonError('Enter a document title of no more than 255 characters.');
        if ($text === '') return $this->jsonError('Fulltext body is required.');

        $token = trim((string) $this->request->getPost('upload_token'));
        if ($id === null && $token === '') return $this->jsonError('Upload and process a PDF before saving this entry.');
        $oldPdf = (string) ($existing['pdf_path'] ?? '');
        $relativePdf = $oldPdf;
        $service = new LibraryArchiveDocumentService();
        if ($token !== '') {
            $relativePdf = 'legislative-library/files/' . bin2hex(random_bytes(24)) . '.pdf';
            try {
                $service->consume($token, $this->currentUserId(), WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $relativePdf));
            } catch (Throwable $e) {
                return $this->jsonError($e->getMessage());
            }
        }

        $db = db_connect();
        $db->transException(true)->transStart();
        try {
            $values = [
                'document_type' => $type,
                'title' => $title,
                'fulltext_body' => $text,
                'pdf_path' => $relativePdf,
                'updated_by' => $this->currentUserId(),
            ];
            if ($id === null) {
                $values['created_by'] = $this->currentUserId();
                $values['archive_no'] = null;
                $newId = (int) $model->insert($values);
                if ($newId < 1) throw new \RuntimeException('The Library entry could not be saved.');
                $archiveNo = LibraryArchiveModel::formatArchiveNumber($newId);
                if (strlen($archiveNo) !== 9) throw new \RuntimeException('Library archive numbering has reached its capacity.');
                $model->update($newId, ['archive_no' => $archiveNo]);
                $id = $newId;
            } else {
                if ($token === '') unset($values['pdf_path']);
                if (! $model->update($id, $values)) throw new \RuntimeException('The Library entry could not be updated.');
            }
            $db->transComplete();
            if (! $db->transStatus()) throw new \RuntimeException('The Library entry could not be saved.');
            if ($token !== '' && $oldPdf !== '') $service->removeStoredFile($oldPdf);
            $saved = $model->activeEntry($id);
            return $this->response->setJSON(['success' => true, 'message' => 'Library entry saved.', 'id' => $id, 'archive_no' => $saved['archive_no'] ?? ''] + $this->csrfPayload());
        } catch (Throwable $e) {
            $db->transRollback();
            if ($token !== '') $service->removeStoredFile($relativePdf);
            return $this->jsonError($e->getMessage());
        }
    }

    private function canManageLibrary(): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) return false;
        return db_connect()->table('legis_role_permissions rp')
            ->join('legis_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.permission_code', 'legis.library.manage')
            ->countAllResults() > 0;
    }

    private function csrfPayload(): array
    {
        return ['csrfToken' => csrf_token(), 'csrfHash' => csrf_hash()];
    }

    private function jsonError(string $message): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $message] + $this->csrfPayload());
    }
}
