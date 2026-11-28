<?php

namespace App\Controllers;

use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsCbmsService;
use App\Services\Cims\CimsCitizenImportService;
use App\Services\Cims\CimsModuleSyncService;
use Throwable;

class CimsRegistryToolsController extends BaseController
{
    private CimsCitizenImportService $imports;
    private CimsCbmsService $cbms;
    private CimsRegistryModel $registry;
    private CimsModuleSyncService $moduleSync;

    public function __construct()
    {
        $this->imports = new CimsCitizenImportService();
        $this->cbms = new CimsCbmsService();
        $this->registry = new CimsRegistryModel();
        $this->moduleSync = new CimsModuleSyncService();
    }

    public function imports()
    {
        return view('cims/imports', array_merge($this->data, [
            'title' => 'Citizen imports',
            'batches' => db_connect()->table('cims_import_batches')->orderBy('created_at', 'DESC')->limit(30)->get()->getResultArray(),
            'canImport' => $this->hasPermission('cims.imports.manage'),
            'moduleSyncResults' => $this->session->getFlashdata('module_sync_results'),
        ]));
    }

    public function syncModules()
    {
        try {
            $results = $this->moduleSync->sync((int) $this->session->get('userID'));
            $this->session->setFlashdata('module_sync_results', $results);
            $this->session->setFlashdata('notif_success', 'Citizen source synchronization finished. Review the per-module results.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function stageImport()
    {
        try {
            $file = $this->request->getFile('csv_file');
            $maxBytes = max(1, (int) env('CIMS_IMPORT_MAX_MB', 10)) * 1024 * 1024;
            if ($file === null || ! $file->isValid() || strtolower($file->getClientExtension()) !== 'csv' || $file->getSize() > $maxBytes) {
                throw new \InvalidArgumentException('Choose a valid CSV file.');
            }
            $id = $this->imports->stage($file->getTempName(), $file->getClientName(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Import preview created. Review invalid rows before posting the valid rows.');
            return redirect()->to(base_url('cims/imports/' . $id));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function importBatch(int $id)
    {
        $batch = $this->imports->batch($id);
        if ($batch === null) return $this->notFound();
        return view('cims/import_batch', array_merge($this->data, [
            'title' => 'Review citizen import', 'batch' => $batch, 'canImport' => $this->hasPermission('cims.imports.manage'),
        ]));
    }

    public function postImport(int $id)
    {
        try {
            $count = $this->imports->post($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', $count . ' citizen record(s) imported. Invalid rows remain in the batch for review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports/' . $id));
    }

    public function cancelImport(int $id)
    {
        try {
            $this->imports->cancel($id);
            $this->session->setFlashdata('notif_success', 'Import batch cancelled.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports/' . $id));
    }

    public function exportCitizens()
    {
        $request = [
            'search' => ['value' => trim((string) $this->request->getGet('search'))],
            'barangay_id' => $this->request->getGet('barangay_id'),
            'residency_status' => $this->request->getGet('residency_status'),
            'verification_status' => $this->request->getGet('verification_status'),
        ];
        $rows = $this->registry->citizensForExport($request);
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['citizen_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'sex', 'civil_status', 'nationality', 'occupation', 'educational_attainment', 'residency_status', 'verification_status', 'record_status', 'barangay', 'household_no']);
        foreach ($rows as $row) {
            $values = array_values($row);
            foreach ($values as &$value) {
                $value = (string) ($value ?? '');
                if (preg_match('/^[=+@\-\t\r]/', $value) === 1) $value = "'" . $value;
            }
            unset($value);
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="cims-citizens-' . date('Y-m-d') . '.csv"')
            ->setBody($csv);
    }

    public function printCard(int $id)
    {
        $citizen = $this->registry->citizen($id);
        if ($citizen === null) return $this->notFound();
        return view('cims/citizen_card_page', ['citizen' => $citizen, 'systemName' => $this->data['SystemPreferences']['application_name'] ?? 'Municipal Government']);
    }

    public function cbms()
    {
        return view('cims/cbms', array_merge($this->data, [
            'title' => 'CBMS rounds', 'rounds' => $this->cbms->rounds(), 'barangays' => $this->registry->barangays(),
            'canManage' => $this->hasPermission('cims.cbms.manage'),
        ]));
    }

    public function createCbmsRound()
    {
        try {
            $id = $this->cbms->createRound($this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'CBMS round created.');
            return redirect()->to(base_url('cims/cbms/' . $id));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function closeCbmsRound(int $id)
    {
        try {
            $this->cbms->closeRound($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'CBMS round closed.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/cbms/' . $id));
    }

    public function cbmsRound(int $id)
    {
        $round = $this->cbms->round($id);
        if ($round === null) return $this->notFound();
        $householdsQuery = db_connect()->table('cims_households h')->select('h.id, h.household_no, h.reference_label')->join('cims_addresses a', 'a.id = h.dwelling_address_id', 'left')
            ->where('h.status', 'active');
        if (! empty($round['barangay_id'])) $householdsQuery->where('a.barangay_id', $round['barangay_id']);
        return view('cims/cbms_round', array_merge($this->data, [
            'title' => $round['name'], 'round' => $round,
            'households' => $householdsQuery->orderBy('h.household_no')->get()->getResultArray(),
            'canManage' => $this->hasPermission('cims.cbms.manage'), 'canReview' => $this->hasPermission('cims.cbms.review'),
        ]));
    }

    public function saveCbmsObservation(int $id)
    {
        try {
            $this->cbms->saveObservation($id, $this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Household observation saved for review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/cbms/' . $id));
    }

    public function reviewCbmsObservation(int $id, string $decision)
    {
        try {
            $this->cbms->reviewObservation($id, $decision, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'CBMS observation review saved.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->back();
    }

    private function hasPermission(string $code): bool
    {
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', (int) $this->session->get('role'))->where('p.permission_code', $code)->countAllResults() > 0;
    }

    private function notFound()
    {
        return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'CIMS record not found.']));
    }
}
