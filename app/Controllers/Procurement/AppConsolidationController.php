<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Models\Procurement\PpmpModel;

class AppConsolidationController extends BaseController
{
    private PpmpModel $ppmpModel;

    public function __construct()
    {
        $this->ppmpModel = new PpmpModel();
    }

    public function index()
    {
        $fiscalYear = (int) ($this->request->getGet('fiscal_year') ?: date('Y'));
        $appData    = $this->ppmpModel->getAppConsolidationData($fiscalYear);

        return view('procurement/app/index', array_merge($this->data, [
            'title'      => 'Annual Procurement Plan (APP) Consolidation — FY ' . $fiscalYear,
            'fiscalYear' => $fiscalYear,
            'appData'    => $appData,
        ]));
    }

    public function consolidate()
    {
        $fiscalYear = (int) ($this->request->getPost('fiscal_year') ?: date('Y'));

        $db = db_connect();
        $db->transStart();

        $eligible = $db->table('ppmps')
            ->where('fiscal_year', $fiscalYear)
            ->where('plan_type', 'final')
            ->where('status', 'approved')
            ->get()
            ->getResultArray();

        if ($eligible === []) {
            $db->transComplete();
            $this->session->setFlashdata('notif_error', 'No newly approved Final PPMPs found for FY ' . $fiscalYear . ' to consolidate.');
            return redirect()->to(base_url('procurement/app?fiscal_year=' . $fiscalYear));
        }

        $db->table('ppmps')
            ->where('fiscal_year', $fiscalYear)
            ->where('plan_type', 'final')
            ->where('status', 'approved')
            ->update([
                'status'     => 'consolidated',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            $this->session->setFlashdata('notif_error', 'Database error while consolidating PPMPs into the APP.');
        } else {
            $this->session->setFlashdata('notif_success', count($eligible) . ' approved Final PPMP(s) consolidated into the FY ' . $fiscalYear . ' APP.');
        }

        return redirect()->to(base_url('procurement/app?fiscal_year=' . $fiscalYear));
    }
}
