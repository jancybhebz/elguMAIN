<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Filters\RoleFilter;
use App\Models\Procurement\MarketScopingModel;
use App\Models\Procurement\PpmpModel;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Services\Procurement\PpmpExcelImportService;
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

        $settings     = (new ProcurementSettingsModel())->getAll();
        $scopingModel = new MarketScopingModel();

        return view('procurement/ppmp/index', array_merge($this->data, [
            'title'              => 'Project Procurement Management Plans (PPMP)',
            'ppmps'              => $ppmps,
            'offices'            => $offices,
            'filters'            => $filters,
            'totalBudget'        => $totalBudget,
            'statusCounts'       => $statusCounts,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'supportingDocTypes' => $settings['supporting_doc_types'] ?? ['Market Scoping Checklist'],
            'existingScopings'   => $scopingModel->getRecentList(null, 50),
        ]));
    }

    public function create()
    {
        $offices      = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();
        $userOfficeId = (int) ($this->data['user']['office_id'] ?? 0);
        $settings     = (new ProcurementSettingsModel())->getAll();
        $scopingModel = new MarketScopingModel();
        $isModal      = $this->isModalRequest();

        $viewData = array_merge($this->data, [
            'title'              => 'New NGPA PPMP (RA 12009)',
            'mode'               => 'create',
            'ppmp'               => [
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
            'offices'            => $offices,
            'procurementModes'   => $settings['procurement_modes'] ?? self::PROCUREMENT_MODES,
            'fundSources'        => $settings['fund_sources'] ?? self::FUND_SOURCES,
            'supportingDocTypes' => $settings['supporting_doc_types'] ?? ['Market Scoping Checklist'],
            'existingScopings'   => $scopingModel->getRecentList(null, 50),
            'suggestedCode'      => $scopingModel->generateScopingCode((int) date('Y')),
            'isModal'            => $isModal,
            'returnTo'           => $isModal ? 'index' : '',
        ]);

        if ($isModal) {
            return view('procurement/ppmp/_form_fields', $viewData);
        }

        return view('procurement/ppmp/form', $viewData);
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

            return $this->actionSuccessResponse('PPMP saved as draft successfully.', base_url('procurement/ppmp/' . $id));
        } catch (Throwable $e) {
            return $this->actionErrorResponse($e->getMessage());
        }
    }

    public function show(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        $viewData = array_merge($this->data, [
            'title'      => 'PPMP ' . $ppmp['ppmp_no'],
            'ppmp'       => $ppmp,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'isModal'    => $this->isModalRequest(),
            'returnTo'   => $this->isModalRequest() ? 'index' : '',
        ]);

        if ($viewData['isModal']) {
            return view('procurement/ppmp/_show_content', $viewData);
        }

        return view('procurement/ppmp/show', $viewData);
    }

    public function edit(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        $isModal = $this->isModalRequest();
        if ($ppmp['status'] !== 'draft') {
            $msg = 'Only draft PPMPs can be edited. Clone a revision to modify an approved PPMP.';
            if ($isModal) {
                return $this->response->setStatusCode(422)->setBody('<div class="alert alert-warning mb-0">' . esc($msg) . '</div>');
            }
            $this->session->setFlashdata('notif_error', $msg);
            return redirect()->to(base_url('procurement/ppmp/' . $id));
        }

        if (empty($ppmp['items'])) {
            $ppmp['items'] = [$this->blankItem()];
        }

        $offices      = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();
        $settings     = (new ProcurementSettingsModel())->getAll();
        $scopingModel = new MarketScopingModel();

        $viewData = array_merge($this->data, [
            'title'              => 'Edit PPMP ' . $ppmp['ppmp_no'],
            'mode'               => 'edit',
            'ppmp'               => $ppmp,
            'offices'            => $offices,
            'procurementModes'   => $settings['procurement_modes'] ?? self::PROCUREMENT_MODES,
            'fundSources'        => $settings['fund_sources'] ?? self::FUND_SOURCES,
            'supportingDocTypes' => $settings['supporting_doc_types'] ?? ['Market Scoping Checklist'],
            'existingScopings'   => $scopingModel->getRecentList($id, 50),
            'suggestedCode'      => $scopingModel->generateScopingCode((int) $ppmp['fiscal_year']),
            'isModal'            => $isModal,
            'returnTo'           => $isModal ? 'index' : '',
        ]);

        if ($isModal) {
            return view('procurement/ppmp/_form_fields', $viewData);
        }

        return view('procurement/ppmp/form', $viewData);
    }

    public function update(int $id)
    {
        $existing = $this->ppmpModel->find($id);
        if ($existing === null) {
            return $this->actionErrorResponse('PPMP record not found.', 404);
        }

        if ($existing['status'] !== 'draft') {
            return $this->actionErrorResponse('Only draft PPMPs can be updated.', 422, $this->postActionRedirectUrl($id));
        }

        try {
            $header = $this->extractHeaderFromPost();
            $uploadedPath = $this->handleScopingUpload($this->request->getFile('market_scoping_file'));
            if ($uploadedPath !== null) {
                $header['market_scoping_file'] = $uploadedPath;
            }

            $items = $this->extractItemsFromPost();
            $this->ppmpModel->saveWithItems($header, $items, $id);

            return $this->actionSuccessResponse('PPMP updated successfully.', $this->postActionRedirectUrl($id));
        } catch (Throwable $e) {
            return $this->actionErrorResponse($e->getMessage());
        }
    }

    public function submit(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->actionErrorResponse('PPMP record not found.', 404);
        }

        if ($ppmp['status'] !== 'draft') {
            return $this->actionErrorResponse('Only draft PPMPs can be submitted.', 422, $this->postActionRedirectUrl($id));
        }

        if (count($ppmp['items']) < 1) {
            return $this->actionErrorResponse('Submission blocked: at least one (1) line item is required.', 422, $this->postActionRedirectUrl($id));
        }

        $settings = (new ProcurementSettingsModel())->getAll();
        if (! empty($settings['require_market_scoping_file']) && $settings['require_market_scoping_file'] === '1') {
            if (trim((string) ($ppmp['market_scoping_file'] ?? '')) === '') {
                return $this->actionErrorResponse('Submission blocked by Preferences: Market Scoping Checklist file attachment is required.', 422, $this->postActionRedirectUrl($id));
            }
        } elseif (trim((string) ($ppmp['market_scoping_ref'] ?? '')) === '' && trim((string) ($ppmp['market_scoping_file'] ?? '')) === '') {
            return $this->actionErrorResponse('Submission blocked under RA 12009 IRR Sec. 10.1: Market Scoping Reference or Checklist attachment is required.', 422, $this->postActionRedirectUrl($id));
        }

        $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'Department Head');
        $this->ppmpModel->update($id, [
            'status'            => 'submitted',
            'submitted_by_name' => $actorName,
            'submitted_date'    => date('Y-m-d'),
        ]);

        return $this->actionSuccessResponse('PPMP submitted for Budget Officer verification.', $this->postActionRedirectUrl($id));
    }

    public function verifyBudget(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->actionErrorResponse('PPMP record not found.', 404);
        }

        if ($ppmp['status'] !== 'submitted') {
            return $this->actionErrorResponse('Only submitted PPMPs can be verified by the Budget Officer.', 422, $this->postActionRedirectUrl($id));
        }

        foreach ($ppmp['items'] as $idx => $item) {
            if (trim((string) ($item['source_of_funds'] ?? '')) === '' || (float) ($item['estimated_budget'] ?? 0) <= 0) {
                return $this->actionErrorResponse('Verification blocked: Line item #' . ($idx + 1) . ' has missing Source of Funds or invalid Estimated Budget.', 422, $this->postActionRedirectUrl($id));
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
        return $this->actionSuccessResponse('Source of funds and budget ceiling verified. Ready for HoPE approval.', $this->postActionRedirectUrl($id));
    }

    public function approve(int $id)
    {
        $ppmp = $this->ppmpModel->find($id);
        if ($ppmp === null) {
            return $this->actionErrorResponse('PPMP record not found.', 404);
        }

        if ($ppmp['status'] !== 'budget_verified') {
            return $this->actionErrorResponse('Only budget-verified PPMPs can be approved by the HoPE.', 422, $this->postActionRedirectUrl($id));
        }

        $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'Local Chief Executive');
        $this->ppmpModel->update($id, [
            'status'           => 'approved',
            'approved_by_name' => $actorName,
            'approved_date'    => date('Y-m-d'),
        ]);

        return $this->actionSuccessResponse('PPMP approved by HoPE.', $this->postActionRedirectUrl($id));
    }

    public function returnToDraft(int $id)
    {
        $ppmp = $this->ppmpModel->find($id);
        if ($ppmp === null) {
            return $this->actionErrorResponse('PPMP record not found.', 404);
        }

        if (! in_array($ppmp['status'], ['submitted', 'budget_verified'], true)) {
            return $this->actionErrorResponse('Only submitted or budget-verified PPMPs can be returned to draft.', 422, $this->postActionRedirectUrl($id));
        }

        $remarks = trim((string) $this->request->getPost('remarks'));
        $this->ppmpModel->update($id, [
            'status'  => 'draft',
            'remarks' => $remarks !== '' ? $remarks : 'Returned for revision.',
        ]);

        return $this->actionSuccessResponse('PPMP returned to draft status.', $this->postActionRedirectUrl($id));
    }

    public function cloneRevision(int $id)
    {
        try {
            $actorName = (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'End User');
            $actorId   = (int) $this->session->get('userID');
            $remarks   = trim((string) $this->request->getPost('remarks'));

            $newId = $this->ppmpModel->cloneRevision($id, $actorName, $actorId, $remarks);
            $redirectUrl = $this->request->getPost('return_to') === 'index'
                ? base_url('procurement/ppmp?open_edit=' . $newId)
                : base_url('procurement/ppmp/' . $newId . '/edit');

            return $this->actionSuccessResponse(
                'Revision cloned successfully. You may now edit the new version.',
                $redirectUrl,
                ['open_edit_id' => $newId]
            );
        } catch (Throwable $e) {
            return $this->actionErrorResponse($e->getMessage(), 422, $this->postActionRedirectUrl($id));
        }
    }

    private function isModalRequest(): bool
    {
        return $this->request->getGet('modal') === '1' || $this->request->isAJAX();
    }

    private function postActionRedirectUrl(int $id): string
    {
        if ($this->request->getPost('return_to') === 'index') {
            return base_url('procurement/ppmp');
        }

        return base_url('procurement/ppmp/' . $id);
    }

    private function actionSuccessResponse(string $message, string $redirectUrl, array $extra = [])
    {
        $this->session->setFlashdata('notif_success', $message);
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(array_merge([
                'success'      => true,
                'message'      => $message,
                'redirect_url' => $redirectUrl,
                'csrf_token'   => csrf_token(),
                'csrf_hash'    => csrf_hash(),
            ], $extra));
        }

        return redirect()->to($redirectUrl);
    }

    private function actionErrorResponse(string $message, int $statusCode = 422, ?string $redirectUrl = null)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($statusCode)->setJSON([
                'success'    => false,
                'message'    => $message,
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        if ($statusCode === 404 && $redirectUrl === null) {
            return $this->response->setStatusCode(404)->setBody($message);
        }

        $this->session->setFlashdata('notif_error', $message);
        if ($redirectUrl !== null) {
            return redirect()->to($redirectUrl);
        }

        return redirect()->back()->withInput();
    }

    public function importPreview()
    {
        try {
            $file = $this->request->getFile('excel_file');
            if ($file === null || ! $file->isValid()) {
                throw new \RuntimeException('Please select a valid .xlsx, .xls, or .csv file.');
            }

            $ext = strtolower($file->getClientExtension());
            if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
                throw new \RuntimeException('Only .xlsx, .xls, and .csv files are supported.');
            }

            if ($file->getSizeByUnit('mb') > 10) {
                throw new \RuntimeException('Import file must not exceed 10 MB.');
            }

            $tmpDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads';
            if (! is_dir($tmpDir)) {
                mkdir($tmpDir, 0755, true);
            }

            $tmpName = $file->getRandomName();
            $file->move($tmpDir, $tmpName);
            $tmpPath = $tmpDir . DIRECTORY_SEPARATOR . $tmpName;

            try {
                $sheetIndexRaw = $this->request->getPost('sheet_index');
                $sheetIndex    = ($sheetIndexRaw !== null && $sheetIndexRaw !== '') ? (int) $sheetIndexRaw : null;

                $defaults = [
                    'fiscal_year'       => (int) ($this->request->getPost('fiscal_year') ?: date('Y')),
                    'start_procurement' => trim((string) $this->request->getPost('default_start')),
                    'end_procurement'   => trim((string) $this->request->getPost('default_end')),
                    'delivery_period'   => trim((string) $this->request->getPost('default_delivery')),
                ];

                $parsed = (new PpmpExcelImportService())->parseWorkbook($tmpPath, $sheetIndex, $defaults);
            } finally {
                if (is_file($tmpPath)) {
                    @unlink($tmpPath);
                }
            }

            return $this->response->setJSON([
                'success'    => true,
                'data'       => $parsed,
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'    => false,
                'message'    => $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    public function createMarketScoping()
    {
        try {
            $scopingModel = new MarketScopingModel();
            $ppmpId       = (int) ($this->request->getPost('ppmp_id') ?: 0);
            $fiscalYear   = (int) ($this->request->getPost('fiscal_year') ?: date('Y'));
            $scopingCode  = trim((string) $this->request->getPost('scoping_code'));
            if ($scopingCode === '') {
                $scopingCode = $scopingModel->generateScopingCode($fiscalYear);
            }

            $attachment = $this->handleScopingUpload($this->request->getFile('attachment_file'));
            $userId     = (int) $this->session->get('userID');
            $priceRaw   = trim((string) $this->request->getPost('estimated_market_price'));

            $data = [
                'ppmp_id'                => $ppmpId > 0 ? $ppmpId : null,
                'scoping_code'           => $scopingCode,
                'scoping_title'          => trim((string) $this->request->getPost('scoping_title')),
                'scoping_date'           => trim((string) ($this->request->getPost('scoping_date') ?: date('Y-m-d'))),
                'doc_type'               => trim((string) ($this->request->getPost('doc_type') ?: 'Market Scoping Checklist')),
                'estimated_market_price' => $priceRaw !== '' ? (float) str_replace([',', '₱', ' '], '', $priceRaw) : null,
                'suppliers_consulted'    => trim((string) $this->request->getPost('suppliers_consulted')),
                'attachment_file'        => $attachment,
                'notes'                  => trim((string) $this->request->getPost('notes')),
                'created_by'             => $userId > 0 ? $userId : null,
            ];

            if (! $scopingModel->insert($data)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success'    => false,
                    'message'    => implode(' ', $scopingModel->errors()),
                    'csrf_token' => csrf_token(),
                    'csrf_hash'  => csrf_hash(),
                ]);
            }

            $newId = (int) $scopingModel->getInsertID();
            $label = $data['scoping_code'] . ' — ' . $data['doc_type'] . ' (' . $data['scoping_title'] . ')';

            return $this->response->setJSON([
                'success'    => true,
                'data'       => [
                    'id'              => $newId,
                    'scoping_code'    => $data['scoping_code'],
                    'scoping_title'   => $data['scoping_title'],
                    'doc_type'        => $data['doc_type'],
                    'label'           => mb_substr($label, 0, 255),
                    'attachment_file' => $attachment,
                ],
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'    => false,
                'message'    => $e->getMessage(),
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }
    }

    public function downloadItemScopingFile(int $scopingId)
    {
        $row = (new MarketScopingModel())->find($scopingId);
        if ($row === null || empty($row['attachment_file'])) {
            return $this->response->setStatusCode(404)->setBody('Market scoping attachment not found.');
        }

        $safeName = basename((string) $row['attachment_file']);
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
                'market_scoping_id'   => ! empty($row['market_scoping_id']) ? (int) $row['market_scoping_id'] : null,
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
        $settings = (new ProcurementSettingsModel())->getAll();
        $maxMb    = max(1, (int) ($settings['max_upload_mb'] ?? 10));
        if ($file->getSizeByUnit('mb') > $maxMb) {
            throw new \RuntimeException('Market Scoping file must not exceed ' . $maxMb . ' MB.');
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
            'market_scoping_id'   => '',
            'supporting_docs'     => '',
            'remarks'             => '',
        ];
    }

    /** @return list<string> */
    private function currentProcurementPermissions(): array
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        $db = db_connect();
        if ($roleIds === [] || ! $db->tableExists('procurement_role_permissions') || ! $db->tableExists('procurement_permissions')) {
            return [];
        }

        $roleNames = $db->table('user_role')->select('role_name')->whereIn('id', $roleIds)->get()->getResultArray();
        foreach ($roleNames as $role) {
            if (RoleFilter::normalizeRole((string) ($role['role_name'] ?? '')) === 'administrator') {
                return array_values(array_column(
                    $db->table('procurement_permissions')->select('permission_code')->get()->getResultArray(),
                    'permission_code'
                ));
            }
        }

        return array_values(array_unique(array_column(
            $db->table('procurement_role_permissions rp')
                ->select('p.permission_code')
                ->join('procurement_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->get()
                ->getResultArray(),
            'permission_code'
        )));
    }
}
