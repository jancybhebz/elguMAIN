<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Filters\RoleFilter;
use App\Models\Procurement\PpmpModel;
use CodeIgniter\HTTP\Files\UploadedFile;
use Throwable;

class PpmpController extends BaseController
{
    private PpmpModel $ppmpModel;

    public const PROCUREMENT_MODES = [
        'Competitive Bidding',
        'Limited Source Bidding',
        'Competitive Dialogue',
        'Unsolicited Offer with Bid Matching',
        'Direct Contracting',
        'Direct Acquisition',
        'Repeat Order',
        'Small Value Procurement',
        'Negotiated Procurement - Two Failed Biddings',
        'Negotiated Procurement - Emergency Cases',
        'Negotiated Procurement - Agency-to-Agency',
        'Direct Sales',
        'Direct Procurement for STI',
    ];

    public const FUND_SOURCES = [
        'General Fund',
        '20% Development Fund',
        'Special Education Fund (SEF)',
        'LDRRMF (5% Calamity Fund)',
        'Trust Fund',
        'Special Account - Economic Enterprise',
    ];

    public function __construct()
    {
        $this->ppmpModel = new PpmpModel();
    }

    public function index()
    {
        $filters = [
            'fiscal_year' => $this->request->getGet('fiscal_year') ?: '',
            'office_id'   => $this->request->getGet('office_id') ?: '',
            'plan_type'   => $this->request->getGet('plan_type') ?: '',
            'status'      => $this->request->getGet('status') ?: '',
        ];

        $ppmps   = $this->ppmpModel->getFilteredList($filters);
        $offices = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();

        $totalBudget = 0.0;
        $statusCounts = ['draft' => 0, 'submitted' => 0, 'budget_verified' => 0, 'approved' => 0, 'consolidated' => 0];
        foreach ($ppmps as $row) {
            $totalBudget += (float) ($row['total_budget'] ?? 0);
            $st = (string) ($row['status'] ?? 'draft');
            if (isset($statusCounts[$st])) {
                $statusCounts[$st]++;
            }
        }

        return view('procurement/ppmp/index', array_merge($this->data, [
            'title'        => 'Project Procurement Management Plans (PPMP)',
            'ppmps'        => $ppmps,
            'offices'      => $offices,
            'filters'      => $filters,
            'totalBudget'  => $totalBudget,
            'statusCounts' => $statusCounts,
            'roleSlug'     => $this->currentRoleSlug(),
        ]));
    }

    public function create()
    {
        $offices = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();
        $userOfficeId = (int) ($this->data['user']['office_id'] ?? 0);

        return view('procurement/ppmp/form', array_merge($this->data, [
            'title'            => 'New NGPA PPMP (RA 12009)',
            'mode'             => 'create',
            'ppmp'             => [
                'id'                 => null,
                'ppmp_no'            => 'Auto-generated on save',
                'fiscal_year'        => date('Y'),
                'plan_type'          => 'indicative',
                'office_id'          => $userOfficeId > 0 ? $userOfficeId : ($offices[0]['id'] ?? ''),
                'market_scoping_ref' => '',
                'market_scoping_file'=> '',
                'prepared_by_name'   => (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? ''),
                'remarks'            => '',
                'items'              => [$this->blankItem()],
            ],
            'offices'          => $offices,
            'procurementModes' => self::PROCUREMENT_MODES,
            'fundSources'      => self::FUND_SOURCES,
        ]));
    }

    public function store()
    {
        try {
            $header = $this->extractHeaderFromPost();
            $userId = (int) $this->session->get('userID');
            $header['created_by']    = $userId > 0 ? $userId : null;
            $header['prepared_date'] = date('Y-m-d');
            $header['status']        = 'draft';

            $uploadedPath = $this->handleScopingUpload($this->request->getFile('market_scoping_file'));
            if ($uploadedPath !== null) {
                $header['market_scoping_file'] = $uploadedPath;
            }

            $items = $this->extractItemsFromPost();
            $id = $this->ppmpModel->saveWithItems($header, $items, null);

            $this->session->setFlashdata('notif_success', 'PPMP saved as draft successfully.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function show(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        return view('procurement/ppmp/show', array_merge($this->data, [
            'title'    => 'PPMP ' . $ppmp['ppmp_no'],
            'ppmp'     => $ppmp,
            'roleSlug' => $this->currentRoleSlug(),
        ]));
    }

    public function edit(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if ($ppmp['status'] !== 'draft') {
            $this->session->setFlashdata('notif_error', 'Only draft PPMPs can be edited. Clone a revision to modify an approved PPMP.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        if (empty($ppmp['items'])) {
            $ppmp['items'] = [$this->blankItem()];
        }

        $offices = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();

        return view('procurement/ppmp/form', array_merge($this->data, [
            'title'            => 'Edit PPMP ' . $ppmp['ppmp_no'],
            'mode'             => 'edit',
            'ppmp'             => $ppmp,
            'offices'          => $offices,
            'procurementModes' => self::PROCUREMENT_MODES,
            'fundSources'      => self::FUND_SOURCES,
        ]));
    }

    public function update(int $id)
    {
        $existing = $this->ppmpModel->find($id);
        if ($existing === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if ($existing['status'] !== 'draft') {
            $this->session->setFlashdata('notif_error', 'Only draft PPMPs can be updated.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        try {
            $header = $this->extractHeaderFromPost();
            $uploadedPath = $this->handleScopingUpload($this->request->getFile('market_scoping_file'));
            if ($uploadedPath !== null) {
                $header['market_scoping_file'] = $uploadedPath;
            }

            $items = $this->extractItemsFromPost();
            $this->ppmpModel->saveWithItems($header, $items, $id);

            $this->session->setFlashdata('notif_success', 'PPMP updated successfully.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function submit(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if ($ppmp['status'] !== 'draft') {
            $this->session->setFlashdata('notif_error', 'Only draft PPMPs can be submitted.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        if (count($ppmp['items']) < 1) {
            $this->session->setFlashdata('notif_error', 'Submission blocked: at least one (1) line item is required.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        if (trim((string) ($ppmp['market_scoping_ref'] ?? '')) === '' && trim((string) ($ppmp['market_scoping_file'] ?? '')) === '') {
            $this->session->setFlashdata('notif_error', 'Submission blocked under RA 12009 IRR Sec. 10.1: Market Scoping Reference or Checklist attachment is required.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'Department Head');
        $this->ppmpModel->update($id, [
            'status'            => 'submitted',
            'submitted_by_name' => $actorName,
            'submitted_date'    => date('Y-m-d'),
        ]);

        $this->session->setFlashdata('notif_success', 'PPMP submitted for Budget Officer verification.');
        return redirect()->to(base_url('procurement/ppmp/' . $id));
    }

    public function verifyBudget(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if ($ppmp['status'] !== 'submitted') {
            $this->session->setFlashdata('notif_error', 'Only submitted PPMPs can be verified by the Budget Officer.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        foreach ($ppmp['items'] as $idx => $item) {
            if (trim((string) ($item['source_of_funds'] ?? '')) === '' || (float) ($item['estimated_budget'] ?? 0) <= 0) {
                $this->session->setFlashdata('notif_error', 'Verification blocked: Line item #' . ($idx + 1) . ' has missing Source of Funds or invalid Estimated Budget.');
                return redirect()->to(base_url('procurement/ppmp/' . $id));
            }
        }

        $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'LGU Budget Officer');
        $remarks   = trim((string) $this->request->getPost('remarks'));

        $update = [
            'status'           => 'budget_verified',
            'verified_by_name' => $actorName,
            'verified_date'    => date('Y-m-d'),
        ];
        if ($remarks !== '') {
            $update['remarks'] = $remarks;
        }

        $this->ppmpModel->update($id, $update);
        $this->session->setFlashdata('notif_success', 'Source of funds and budget ceiling verified. Ready for HoPE approval.');
        return redirect()->to(base_url('procurement/ppmp/' . $id));
    }

    public function approve(int $id)
    {
        $ppmp = $this->ppmpModel->find($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if ($ppmp['status'] !== 'budget_verified') {
            $this->session->setFlashdata('notif_error', 'Only budget-verified PPMPs can be approved by the HoPE.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'Local Chief Executive');
        $this->ppmpModel->update($id, [
            'status'           => 'approved',
            'approved_by_name' => $actorName,
            'approved_date'    => date('Y-m-d'),
        ]);

        $this->session->setFlashdata('notif_success', 'PPMP approved by HoPE.');
        return redirect()->to(base_url('procurement/ppmp/' . $id));
    }

    public function returnToDraft(int $id)
    {
        $ppmp = $this->ppmpModel->find($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        if (! in_array($ppmp['status'], ['submitted', 'budget_verified'], true)) {
            $this->session->setFlashdata('notif_error', 'Only submitted or budget-verified PPMPs can be returned to draft.');
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        $remarks = trim((string) $this->request->getPost('remarks'));
        $this->ppmpModel->update($id, [
            'status'  => 'draft',
            'remarks' => $remarks !== '' ? $remarks : 'Returned for revision.',
        ]);

        $this->session->setFlashdata('notif_success', 'PPMP returned to draft status.');
        return redirect()->to(base_url('procurement/ppmp/' . $id));
    }

    public function cloneRevision(int $id)
    {
        try {
            $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'End User');
            $actorId   = (int) $this->session->get('userID');
            $remarks   = trim((string) $this->request->getPost('remarks'));

            $newId = $this->ppmpModel->cloneRevision($id, $actorName, $actorId, $remarks);
            $this->session->setFlashdata('notif_success', 'Revision cloned successfully. You may now edit the new version.');
            return redirect()->to(base_url('procurement/ppmp/' . $newId . '/edit'));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }
    }

    public function downloadScopingFile(int $id)
    {
        $ppmp = $this->ppmpModel->find($id);
        if ($ppmp === null || empty($ppmp['market_scoping_file'])) {
            return $this->response->setStatusCode(404)->setBody('Market scoping attachment not found.');
        }

        $safeName = basename((string) $ppmp['market_scoping_file']);
        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'procurement-scoping' . DIRECTORY_SEPARATOR . $safeName;
        if (! is_file($fullPath)) {
            return $this->response->setStatusCode(404)->setBody('Attachment file missing on server.');
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
            ->setBody((string) file_get_contents($fullPath));
    }

    private function extractHeaderFromPost(): array
    {
        return [
            'fiscal_year'        => (int) $this->request->getPost('fiscal_year'),
            'plan_type'          => (string) $this->request->getPost('plan_type'),
            'office_id'          => (int) $this->request->getPost('office_id'),
            'market_scoping_ref' => trim((string) $this->request->getPost('market_scoping_ref')),
            'prepared_by_name'   => trim((string) $this->request->getPost('prepared_by_name')),
            'remarks'            => trim((string) $this->request->getPost('remarks')),
        ];
    }

    private function extractItemsFromPost(): array
    {
        $rawItems = $this->request->getPost('items');
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }
            $desc = trim((string) ($row['project_description'] ?? ''));
            if ($desc === '' && empty($row['estimated_budget'])) {
                continue;
            }

            $items[] = [
                'project_description' => $desc,
                'project_type'        => trim((string) ($row['project_type'] ?? 'Goods')),
                'quantity_size'       => trim((string) ($row['quantity_size'] ?? '')),
                'procurement_mode'    => trim((string) ($row['procurement_mode'] ?? '')),
                'pre_proc_conference' => ! empty($row['pre_proc_conference']) ? 1 : 0,
                'start_procurement'   => trim((string) ($row['start_procurement'] ?? '')),
                'end_procurement'     => trim((string) ($row['end_procurement'] ?? '')),
                'delivery_period'     => trim((string) ($row['delivery_period'] ?? '')),
                'source_of_funds'     => trim((string) ($row['source_of_funds'] ?? '')),
                'estimated_budget'    => (float) str_replace([',', '₱', 'PhP', ' '], '', (string) ($row['estimated_budget'] ?? '0')),
                'supporting_docs'     => trim((string) ($row['supporting_docs'] ?? '')),
                'remarks'             => trim((string) ($row['remarks'] ?? '')),
            ];
        }

        return $items;
    }

    private function handleScopingUpload(?UploadedFile $file): ?string
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid()) {
            throw new \RuntimeException('Invalid Market Scoping file upload: ' . $file->getErrorString());
        }
        if ($file->getSizeByUnit('mb') > 10) {
            throw new \RuntimeException('Market Scoping file must not exceed 10 MB.');
        }

        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            throw new \RuntimeException('Market Scoping file must be PDF, JPG, or PNG.');
        }

        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'procurement-scoping';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($dir, $newName);

        return $newName;
    }

    private function blankItem(): array
    {
        return [
            'project_description' => '',
            'project_type'        => 'Goods',
            'quantity_size'       => '',
            'procurement_mode'    => 'Competitive Bidding',
            'pre_proc_conference' => 0,
            'start_procurement'   => '01/' . date('Y'),
            'end_procurement'     => '03/' . date('Y'),
            'delivery_period'     => '04/' . date('Y'),
            'source_of_funds'     => 'General Fund',
            'estimated_budget'    => '0.00',
            'supporting_docs'     => 'Market Scoping Checklist',
            'remarks'             => '',
        ];
    }

    private function currentRoleSlug(): string
    {
        $roleId = (int) $this->session->get('role');
        if ($roleId === 1) {
            return 'administrator';
        }
        $row = db_connect()->table('user_role')->select('role_name')->where('id', $roleId)->get()->getRowArray();
        return RoleFilter::normalizeRole((string) ($row['role_name'] ?? ''));
    }
}
