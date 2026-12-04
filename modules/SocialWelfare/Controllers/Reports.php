<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\ResponseInterface;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\BeneficiaryModel;
use Modules\SocialWelfare\Models\CaseModel;
use Modules\SocialWelfare\Models\CaseReferralModel;
use Modules\SocialWelfare\Models\FundAllocationModel;
use Modules\SocialWelfare\Models\HouseholdMemberModel;
use Modules\SocialWelfare\Models\SignatoryModel;
use Modules\SocialWelfare\Services\ComplianceReportService;

class Reports extends BaseSwController
{
    public function index(): string
    {
        $db = db_connect();
        $barangays = $db->table('cims_barangays')->where('active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $ledger = (new FundAllocationModel())->getUtilizationLedger((int) date('Y'));
        [$byBarangay, $bySector] = $this->aggregateDemographics();

        return $this->swView('reports/index', [
            'title' => 'LGU Compliance Reports & Analytics',
            'barangays' => $barangays,
            'ledger' => $ledger,
            'byBarangay' => $byBarangay,
            'bySector' => $bySector,
        ]);
    }

    public function gis(int $requestId): ResponseInterface
    {
        $req = (new AssistanceRequestModel())->getFullDetail($requestId);
        if ($req === null) {
            return $this->response->setStatusCode(404)->setBody('Request not found.');
        }

        $household = (new HouseholdMemberModel())->getByBeneficiary((int) $req['beneficiary_id']);
        $signatories = (new SignatoryModel())->getActiveMap();
        $reportSvc = new ComplianceReportService();
        $qrUri = $reportSvc->generateVerificationQrDataUri((string) $req['control_no'], (string) $req['verification_hash']);

        $html = view('Modules\\SocialWelfare\\Views\\pdf\\gis', [
            'req' => $req,
            'household' => $household,
            'signatories' => $signatories,
            'qrUri' => $qrUri,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);

        $pdf = $reportSvc->renderPdf($html, "GIS-{$req['control_no']}.pdf", 'legal', 'portrait');
        return $this->pdfResponse($pdf, "GIS-{$req['control_no']}.pdf");
    }

    public function certificateOfEligibility(int $requestId): ResponseInterface
    {
        $req = (new AssistanceRequestModel())->getFullDetail($requestId);
        if ($req === null) {
            return $this->response->setStatusCode(404)->setBody('Request not found.');
        }

        $signatories = (new SignatoryModel())->getActiveMap();
        $reportSvc = new ComplianceReportService();
        $qrUri = $reportSvc->generateVerificationQrDataUri((string) $req['control_no'], (string) $req['verification_hash']);
        $amount = (float) ($req['amount_approved'] > 0 ? $req['amount_approved'] : $req['amount_requested']);

        $html = view('Modules\\SocialWelfare\\Views\\pdf\\certificate_of_eligibility', [
            'req' => $req,
            'checklist' => json_decode((string) ($req['checklist_items'] ?? '{}'), true) ?: [],
            'amountFigures' => $amount,
            'amountWords' => ComplianceReportService::amountToWords($amount),
            'signatories' => $signatories,
            'qrUri' => $qrUri,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);

        $pdf = $reportSvc->renderPdf($html, "CE-{$req['control_no']}.pdf", 'a4', 'portrait');
        return $this->pdfResponse($pdf, "CE-{$req['control_no']}.pdf");
    }

    public function scsr(int $requestId): ResponseInterface
    {
        $req = (new AssistanceRequestModel())->getFullDetail($requestId);
        if ($req === null) {
            return $this->response->setStatusCode(404)->setBody('Request not found.');
        }

        $household = (new HouseholdMemberModel())->getByBeneficiary((int) $req['beneficiary_id']);
        $signatories = (new SignatoryModel())->getActiveMap();
        $reportSvc = new ComplianceReportService();

        $html = view('Modules\\SocialWelfare\\Views\\pdf\\scsr', [
            'req' => $req,
            'household' => $household,
            'signatories' => $signatories,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);

        $pdf = $reportSvc->renderPdf($html, "SCSR-{$req['control_no']}.pdf", 'a4', 'portrait');
        return $this->pdfResponse($pdf, "SCSR-{$req['control_no']}.pdf");
    }

    public function payroll(): ResponseInterface
    {
        $format = strtolower((string) ($this->request->getGet('format') ?: 'pdf'));
        $rows = $this->filterRequestsForReport(['Approved', 'Disbursed']);
        $reportSvc = new ComplianceReportService();

        if ($format === 'xlsx') {
            $xlsx = $reportSvc->buildPayrollXlsx($rows);
            return $this->xlsxResponse($xlsx, 'Cash_Assistance_Payroll_' . date('Ymd') . '.xlsx');
        }

        $signatories = (new SignatoryModel())->getActiveMap();
        $html = view('Modules\\SocialWelfare\\Views\\pdf\\payroll', [
            'rows' => $rows,
            'signatories' => $signatories,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);
        $pdf = $reportSvc->renderPdf($html, 'Cash_Assistance_Payroll.pdf', 'legal', 'landscape');
        return $this->pdfResponse($pdf, 'Cash_Assistance_Payroll_' . date('Ymd') . '.pdf');
    }

    public function liquidation(): ResponseInterface
    {
        $format = strtolower((string) ($this->request->getGet('format') ?: 'pdf'));
        $dvNo = trim((string) $this->request->getGet('dv_no'));
        $cashAdvance = (float) ($this->request->getGet('cash_advance') ?? 0);
        $rows = $this->filterRequestsForReport(['Disbursed'], $dvNo);
        $reportSvc = new ComplianceReportService();

        if ($format === 'xlsx') {
            $xlsx = $reportSvc->buildLiquidationXlsx($rows, $dvNo, $cashAdvance);
            return $this->xlsxResponse($xlsx, 'Liquidation_Report_Appendix44_' . date('Ymd') . '.xlsx');
        }

        $signatories = (new SignatoryModel())->getActiveMap();
        $html = view('Modules\\SocialWelfare\\Views\\pdf\\liquidation', [
            'rows' => $rows,
            'dvNo' => $dvNo,
            'cashAdvance' => $cashAdvance,
            'signatories' => $signatories,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);
        $pdf = $reportSvc->renderPdf($html, 'Liquidation_Report_Appendix44.pdf', 'a4', 'portrait');
        return $this->pdfResponse($pdf, 'Liquidation_Report_Appendix44_' . date('Ymd') . '.pdf');
    }

    public function exportDemographics(): ResponseInterface
    {
        [$byBarangay, $bySector] = $this->aggregateDemographics();
        $xlsx = (new ComplianceReportService())->buildDemographicsXlsx($byBarangay, $bySector);
        return $this->xlsxResponse($xlsx, 'Social_Welfare_Demographics_' . date('Ymd') . '.xlsx');
    }

    public function referralLetter(int $referralId): ResponseInterface
    {
        $referral = (new CaseReferralModel())->find($referralId);
        if ($referral === null) {
            return $this->response->setStatusCode(404)->setBody('Referral not found.');
        }
        $case = (new CaseModel())->find((int) $referral['case_id']);
        $beneficiary = $case ? (new BeneficiaryModel())->find((int) $case['beneficiary_id']) : null;
        $signatories = (new SignatoryModel())->getActiveMap();

        $html = view('Modules\\SocialWelfare\\Views\\pdf\\referral_letter', [
            'referral' => $referral,
            'case' => $case,
            'beneficiary' => $beneficiary,
            'signatories' => $signatories,
            'preferences' => $this->data['SystemPreferences'] ?? [],
        ]);

        $pdf = (new ComplianceReportService())->renderPdf($html, "Referral-{$referral['referral_no']}.pdf", 'a4', 'portrait');
        return $this->pdfResponse($pdf, "Referral-{$referral['referral_no']}.pdf");
    }

    /**
     * @param list<string> $statuses
     * @return list<array<string, mixed>>
     */
    private function filterRequestsForReport(array $statuses, string $dvNo = ''): array
    {
        $builder = db_connect()->table('sw_assistance_requests ar')
            ->select('ar.*, b.first_name, b.middle_name, b.last_name, b.suffix, cb.name AS barangay_name')
            ->join('sw_beneficiaries b', 'b.id = ar.beneficiary_id')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->whereIn('ar.status', $statuses);

        $from = trim((string) $this->request->getGet('from'));
        $to = trim((string) $this->request->getGet('to'));
        $barangayId = (int) ($this->request->getGet('barangay_id') ?? 0);

        if ($from !== '') {
            $builder->where('ar.created_at >=', $from . ' 00:00:00');
        }
        if ($to !== '') {
            $builder->where('ar.created_at <=', $to . ' 23:59:59');
        }
        if ($barangayId > 0) {
            $builder->where('b.barangay_id', $barangayId);
        }
        if ($dvNo !== '') {
            $builder->where('ar.cash_advance_dv_no', $dvNo);
        }

        return $builder->orderBy('ar.id', 'ASC')->get()->getResultArray();
    }

    /**
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function aggregateDemographics(): array
    {
        $db = db_connect();
        $byBarangay = $db->table('sw_assistance_requests ar')
            ->select("COALESCE(cb.name, 'Unassigned') AS barangay_name, COUNT(ar.id) AS request_count, COALESCE(SUM(ar.amount_approved), 0) AS total_amount")
            ->join('sw_beneficiaries b', 'b.id = ar.beneficiary_id')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->where('ar.status', 'Disbursed')
            ->groupBy('cb.id, cb.name')
            ->orderBy('total_amount', 'DESC')
            ->get()
            ->getResultArray();

        $rows = $db->table('sw_beneficiaries b')
            ->select('b.id, b.vulnerability_tags, COALESCE(SUM(CASE WHEN ar.status = "Disbursed" THEN ar.amount_approved ELSE 0 END), 0) AS disbursed')
            ->join('sw_assistance_requests ar', 'ar.beneficiary_id = b.id', 'left')
            ->groupBy('b.id, b.vulnerability_tags')
            ->get()
            ->getResultArray();

        $sectors = ['Senior' => [0, 0.0], 'PWD' => [0, 0.0], 'Solo Parent' => [0, 0.0], 'Indigent' => [0, 0.0]];
        foreach ($rows as $row) {
            $tags = json_decode((string) ($row['vulnerability_tags'] ?? '[]'), true) ?: [];
            foreach ($tags as $tag) {
                if (! isset($sectors[$tag])) {
                    $sectors[$tag] = [0, 0.0];
                }
                $sectors[$tag][0]++;
                $sectors[$tag][1] += (float) $row['disbursed'];
            }
        }

        $bySector = [];
        foreach ($sectors as $sector => [$count, $total]) {
            $bySector[] = ['sector' => $sector, 'count' => $count, 'total_amount' => $total];
        }

        return [$byBarangay, $bySector];
    }

    private function pdfResponse(string $binary, string $filename): ResponseInterface
    {
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($binary);
    }

    private function xlsxResponse(string $binary, string $filename): ResponseInterface
    {
        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($binary);
    }
}
