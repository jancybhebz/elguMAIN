<?php

namespace App\Controllers;

use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsDocumentService;
use App\Services\Cims\CimsIdentityWorkflowService;
use Throwable;

class CimsIdentityAdminController extends BaseController
{
    private CimsIdentityWorkflowService $identity;
    private CimsDocumentService $documents;

    public function __construct()
    {
        $this->identity = new CimsIdentityWorkflowService();
        $this->documents = new CimsDocumentService();
    }

    public function verifications()
    {
        return view('cims/verification_queue', array_merge($this->data, [
            'title' => 'Verification queue', 'requests' => $this->identity->pendingVerifications(),
        ]));
    }

    public function requestVerification(int $citizenId)
    {
        try {
            $this->identity->requestCitizenVerification($citizenId, (int) $this->session->get('userID'), (string) $this->request->getPost('remarks'));
            $this->session->setFlashdata('notif_success', 'Citizen record submitted to the verification queue.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $citizenId));
    }

    public function reviewVerification(int $requestId, string $decision)
    {
        try {
            $this->identity->reviewCitizenVerification($requestId, (int) $this->session->get('userID'), $decision === 'approve', (string) $this->request->getPost('remarks'));
            $this->session->setFlashdata('notif_success', 'Verification decision recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/verification'));
    }

    public function uploadDocument(int $citizenId)
    {
        try {
            $file = $this->request->getFile('document');
            if ($file === null) {
                throw new \InvalidArgumentException('Choose a document to upload.');
            }
            $this->documents->storeCitizenUpload($citizenId, (int) $this->session->get('userID'), $file, (string) $this->request->getPost('document_type'));
            $this->session->setFlashdata('notif_success', 'Document stored in private quarantine for scanning and review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $citizenId));
    }

    public function addIdentification(int $citizenId)
    {
        try {
            $this->identity->addIdentification(
                $citizenId, (int) $this->session->get('userID'), (string) $this->request->getPost('id_type'),
                (string) $this->request->getPost('identifier'), (int) $this->request->getPost('document_id') ?: null
            );
            $this->session->setFlashdata('notif_success', 'Identification reference stored encrypted for verification.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $citizenId));
    }

    public function documents()
    {
        $rows = db_connect()->table('cims_documents d')->select('d.id, d.citizen_id, d.document_type, d.original_name, d.mime_type, d.file_size, d.scan_status, d.review_status, d.created_at, c.cid, c.first_name, c.last_name')
            ->join('cims_citizens c', 'c.id = d.citizen_id', 'left')->orderBy('d.created_at', 'DESC')->limit(300)->get()->getResultArray();
        return view('cims/documents', array_merge($this->data, [
            'title' => 'Private documents', 'documents' => $rows,
            'canScan' => $this->hasPermission('cims.documents.scan'), 'canReview' => $this->hasPermission('cims.documents.review'),
        ]));
    }

    public function markDocumentScan(int $id)
    {
        try {
            $clean = $this->request->getPost('result') === 'clean';
            if ($clean && $this->request->getPost('clean_confirmed') !== '1') {
                throw new \InvalidArgumentException('Confirm that the file was scanned with the recorded approved tool.');
            }
            $this->documents->markScanResult($id, (int) $this->session->get('userID'), $clean, (string) $this->request->getPost('scanner'));
            $this->session->setFlashdata('notif_success', 'Document scan result recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/documents'));
    }

    public function reviewDocument(int $id, string $decision)
    {
        try {
            $this->documents->review($id, (int) $this->session->get('userID'), $decision === 'approve');
            $this->session->setFlashdata('notif_success', 'Document review recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/documents'));
    }

    public function downloadDocument(int $id)
    {
        $document = $this->documents->approvedDocumentPath($id);
        if ($document === null) {
            return $this->response->setStatusCode(404);
        }
        return $this->response->download($document['absolute_path'], null)->setFileName($document['original_name']);
    }

    public function duplicates()
    {
        return view('cims/duplicates', array_merge($this->data, [
            'title' => 'Duplicate review', 'cases' => $this->identity->duplicateCases(),
            'confirmed' => $this->identity->duplicateCases('confirmed_duplicate'),
            'citizens' => (new CimsRegistryModel())->activeCitizens(),
        ]));
    }

    public function scanDuplicates(int $citizenId)
    {
        try {
            $count = $this->identity->createDuplicateCases($citizenId, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', $count . ' duplicate candidate case(s) added for manual review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/duplicates'));
    }

    public function scanSelectedDuplicates()
    {
        return $this->scanDuplicates((int) $this->request->getPost('citizen_id'));
    }

    public function reviewDuplicate(int $id)
    {
        try {
            $this->identity->reviewDuplicate($id, (int) $this->session->get('userID'), (string) $this->request->getPost('decision'), (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Duplicate review decision recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/duplicates'));
    }

    public function requestMerge()
    {
        try {
            $this->identity->createMergeRequest(
                (int) $this->request->getPost('source_id'), (int) $this->request->getPost('survivor_id'),
                (int) $this->session->get('userID'), (int) $this->request->getPost('case_id'), (string) $this->request->getPost('note')
            );
            $this->session->setFlashdata('notif_success', 'Merge request submitted for separate approval.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/duplicates'));
    }

    public function mergeRequests()
    {
        return view('cims/merge_requests', array_merge($this->data, [
            'title' => 'Citizen merge requests', 'merges' => $this->identity->pendingMerges(), 'approved' => $this->identity->pendingMerges('approved'),
        ]));
    }

    public function approveMerge(int $id)
    {
        try {
            $this->identity->approveMerge($id, (int) $this->session->get('userID'), (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Merge approved. A separate officer must execute it.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/merges'));
    }

    public function executeMerge(int $id)
    {
        try {
            $this->identity->executeMerge($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Approved citizen merge completed with source identity retained as history.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/merges'));
    }

    public function relationships(int $citizenId)
    {
        $citizen = (new CimsRegistryModel())->citizen($citizenId);
        if ($citizen === null) {
            return $this->response->setStatusCode(404);
        }
        return view('cims/relationships', array_merge($this->data, [
            'title' => 'Citizen relationships', 'citizen' => $citizen,
            'relationships' => $this->identity->relationships($citizenId), 'citizens' => (new CimsRegistryModel())->activeCitizens(),
            'documents' => $this->documents->documentsForCitizen($citizenId),
        ]));
    }

    public function addRelationship(int $citizenId)
    {
        try {
            $evidence = (int) $this->request->getPost('evidence_document_id');
            $this->identity->addRelationship($citizenId, (int) $this->request->getPost('related_citizen_id'), (string) $this->request->getPost('relationship_type'), (int) $this->session->get('userID'), $evidence > 0 ? $evidence : null);
            $this->session->setFlashdata('notif_success', 'Relationship recorded for verification.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $citizenId . '/relationships'));
    }

    public function reviewRelationship(int $id, string $decision)
    {
        try {
            $this->identity->verifyRelationship($id, (int) $this->session->get('userID'), $decision === 'approve');
            $this->session->setFlashdata('notif_success', 'Relationship review recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->back();
    }

    public function pendingRelationships()
    {
        return view('cims/relationship_queue', array_merge($this->data, [
            'title' => 'Relationship review', 'relationships' => $this->identity->pendingRelationships(),
        ]));
    }

    private function hasPermission(string $code): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $code)->countAllResults() > 0;
    }
}
