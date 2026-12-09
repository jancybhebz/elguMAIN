<?php

namespace App\Controllers;

use App\Models\CimsRegistryModel;
use App\Models\CimsSettingsModel;
use App\Services\Cims\CimsCbmsImportService;
use App\Services\Cims\CimsCbmsService;
use App\Services\Cims\CimsCitizenImportService;
use App\Services\Cims\CimsDataToolsService;
use App\Services\Cims\CimsModuleSyncService;
use Throwable;

class CimsRegistryToolsController extends BaseController
{
    private CimsCitizenImportService $imports;
    private CimsCbmsService $cbms;
    private CimsRegistryModel $registry;
    private CimsModuleSyncService $moduleSync;
    private CimsDataToolsService $dataTools;

    public function __construct()
    {
        $this->imports = new CimsCitizenImportService();
        $this->cbms = new CimsCbmsService();
        $this->registry = new CimsRegistryModel();
        $this->moduleSync = new CimsModuleSyncService();
        $this->dataTools = new CimsDataToolsService();
    }

    public function imports()
    {
        $cbmsConfig = (new CimsSettingsModel())->getCbmsApiConfig();
        return view('cims/imports', array_merge($this->data, [
            'title' => 'Citizen imports',
            'batches' => db_connect()->table('cims_import_batches')->orderBy('created_at', 'DESC')->limit(30)->get()->getResultArray(),
            'canImport' => $this->hasPermission('cims.imports.manage'),
            'moduleSyncResults' => $this->session->getFlashdata('module_sync_results'),
            'moduleSyncProgress' => $this->session->getFlashdata('module_sync_progress'),
            'cbmsImportResults' => $this->session->getFlashdata('cbms_import_results'),
            'cbmsApiConfig' => [
                'base_url' => $cbmsConfig['base_url'],
                'has_api_key' => $cbmsConfig['has_api_key'],
                'municipality_code' => $cbmsConfig['municipality_code'],
                'barangay_code' => $cbmsConfig['barangay_code'],
                'last_synced_at' => $cbmsConfig['last_synced_at'],
            ],
            'cbmsApiConfigured' => $cbmsConfig['base_url'] !== '' && $cbmsConfig['has_api_key'],
            'canPurge' => in_array(1, \App\Models\ApplicationModel::resolveSessionRoleIds(), true),
            'purgePreview' => in_array(1, \App\Models\ApplicationModel::resolveSessionRoleIds(), true) ? $this->dataTools->preview() : null,
            'purgeResult' => $this->session->getFlashdata('cims_purge_result'),
        ]));
    }

    public function purgeRecords()
    {
        if ((string) $this->request->getPost('confirmation') !== 'PURGE CIMS') {
            $this->session->setFlashdata('notif_error', 'Enter PURGE CIMS exactly to confirm this action.');
            return redirect()->to(base_url('cims/imports'));
        }
        try {
            @set_time_limit(0);
            $result = $this->dataTools->purge((int) $this->session->get('userID'));
            $this->session->remove('module_sync_state');
            $this->session->setFlashdata('cims_purge_result', $result);
            if ($result['file_failures'] > 0) {
                $this->session->setFlashdata('notif_error', 'CIMS database records were cleared, but ' . (int) $result['file_failures'] . ' private file(s) could not be deleted. Check the application log.');
            } else {
                $this->session->setFlashdata('notif_success', number_format((int) $result['total']) . ' CIMS operational record(s) purged. CIMS setup and source-module records were retained.');
            }
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function syncModules()
    {
        $wantsJson = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');
        try {
            if ($this->request->getPost('reset') === '1') {
                $this->session->remove('module_sync_state');
            }
            $state = $this->session->get('module_sync_state');
            if (! is_array($state)) $state = $this->moduleSync->newSyncState();
            $chunk = $this->moduleSync->syncChunk($state, (int) $this->session->get('userID'), 50);
            if ($chunk['complete']) {
                $this->session->remove('module_sync_state');
                if (! $wantsJson) {
                    $this->session->setFlashdata('module_sync_results', $chunk['state']['results']);
                    $this->session->setFlashdata('notif_success', 'Citizen source synchronization finished. Review the per-module results.');
                }
            } else {
                $this->session->set('module_sync_state', $chunk['state']);
                if (! $wantsJson) {
                    $this->session->setFlashdata('module_sync_progress', [
                        'scanned' => $chunk['state']['scanned'],
                        'source' => $chunk['state']['results'][$chunk['source']]['label'] ?? 'Citizen sources',
                    ]);
                }
            }

            if ($wantsJson) {
                $sourceKey = $chunk['source'];
                $sourceLabel = $sourceKey !== null
                    ? ($chunk['state']['results'][$sourceKey]['label'] ?? 'Citizen sources')
                    : 'Synchronization complete';
                return $this->response->setJSON([
                    'success' => true,
                    'complete' => (bool) $chunk['complete'],
                    'source' => $sourceKey,
                    'source_label' => $sourceLabel,
                    'scanned' => (int) ($chunk['state']['scanned'] ?? 0),
                    'total' => (int) ($chunk['state']['total'] ?? 0),
                    'percent' => (int) ($chunk['percent'] ?? ($chunk['complete'] ? 100 : 0)),
                    'results' => array_values($chunk['state']['results'] ?? []),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        } catch (Throwable $exception) {
            if ($wantsJson) {
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => $exception->getMessage(),
                    'csrf_hash' => csrf_hash(),
                ]);
            }
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function importCbmsCsv()
    {
        try {
            @set_time_limit(0);
            $householdsFile = $this->request->getFile('households_csv');
            $residentsFile = $this->request->getFile('residents_csv');
            $maxBytes = max(1, (int) env('CIMS_IMPORT_MAX_MB', 25)) * 1024 * 1024;
            foreach (['households' => $householdsFile, 'residents' => $residentsFile] as $label => $file) {
                if ($file === null || ! $file->isValid() || strtolower($file->getClientExtension()) !== 'csv' || $file->getSize() > $maxBytes) {
                    throw new \InvalidArgumentException('Choose a valid CBMS ' . $label . ' CSV file.');
                }
            }
            $results = (new CimsCbmsImportService())->importFromCsvFiles(
                $householdsFile->getTempName(),
                $residentsFile->getTempName(),
                (int) $this->session->get('userID')
            );
            $this->session->setFlashdata('cbms_import_results', $results);
            $this->session->setFlashdata('notif_success', sprintf(
                'CBMS import complete: %d households created, %d updated; %d citizens created, %d updated; %d relationships linked.',
                $results['households_created'],
                $results['households_updated'],
                $results['citizens_created'],
                $results['citizens_updated'],
                $results['memberships_linked']
            ));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function saveCbmsApiSettings()
    {
        try {
            (new CimsSettingsModel())->saveCbmsApiConfig($this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'CBMS API settings saved.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function testCbmsApi()
    {
        try {
            $saved = (new CimsSettingsModel())->getCbmsApiConfig();
            $baseUrl = trim((string) $this->request->getPost('cbms_api_base_url')) ?: $saved['base_url'];
            $apiKey = trim((string) $this->request->getPost('cbms_api_key')) ?: $saved['api_key'];
            $municipality = trim((string) $this->request->getPost('cbms_municipality_code'));
            if ($municipality === '') {
                $municipality = $saved['municipality_code'];
            }
            $barangay = trim((string) $this->request->getPost('cbms_barangay_code'));
            if ($barangay === '') {
                $barangay = $saved['barangay_code'];
            }
            $res = (new CimsCbmsImportService())->testApiConnection(
                $baseUrl,
                $apiKey,
                $municipality !== '' ? $municipality : null,
                $barangay !== '' ? $barangay : null
            );
            $this->session->setFlashdata('notif_success', sprintf(
                'CBMS API connection succeeded (households sample: %d, residents sample: %d).',
                $res['households_sample'],
                $res['residents_sample']
            ));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/imports'));
    }

    public function syncCbmsApi()
    {
        try {
            @set_time_limit(0);
            $settings = new CimsSettingsModel();
            $saved = $settings->getCbmsApiConfig();
            $baseUrl = trim((string) $this->request->getPost('cbms_api_base_url')) ?: $saved['base_url'];
            $apiKey = trim((string) $this->request->getPost('cbms_api_key')) ?: $saved['api_key'];
            $municipality = trim((string) $this->request->getPost('cbms_municipality_code'));
            if ($municipality === '') {
                $municipality = $saved['municipality_code'];
            }
            $barangay = trim((string) $this->request->getPost('cbms_barangay_code'));
            if ($barangay === '') {
                $barangay = $saved['barangay_code'];
            }
            $results = (new CimsCbmsImportService())->syncFromApi(
                $baseUrl,
                $apiKey,
                $municipality !== '' ? $municipality : null,
                (int) $this->session->get('userID'),
                $barangay !== '' ? $barangay : null
            );
            $settings->recordCbmsSyncTimestamp((int) $this->session->get('userID'));
            $this->session->setFlashdata('cbms_import_results', $results);
            $this->session->setFlashdata('notif_success', sprintf(
                'CBMS API sync complete: %d households created, %d updated; %d citizens created, %d updated; %d relationships linked.',
                $results['households_created'],
                $results['households_updated'],
                $results['citizens_created'],
                $results['citizens_updated'],
                $results['memberships_linked']
            ));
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
            'record_source' => $this->request->getGet('record_source'),
        ];
        $rows = $this->registry->citizensForExport($request);
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['citizen_id', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'sex', 'civil_status', 'nationality', 'occupation', 'educational_attainment', 'residency_status', 'verification_status', 'record_status', 'record_source', 'barangay', 'household_no']);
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

    public function printBatchCards()
    {
        $rawIds = $this->request->getPost('ids') ?? $this->request->getGet('ids') ?? '';
        $ids = is_array($rawIds) ? $rawIds : explode(',', (string) $rawIds);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return redirect()->to(base_url('cims/citizens'))->with('notif_error', 'Select at least one citizen to print ID cards.');
        }
        $ids = array_slice($ids, 0, 50);
        $citizens = [];
        foreach ($ids as $id) {
            $citizen = $this->registry->citizen($id);
            if ($citizen !== null) {
                $citizens[] = $citizen;
            }
        }
        if ($citizens === []) {
            return redirect()->to(base_url('cims/citizens'))->with('notif_error', 'No active citizens found for batch ID printing.');
        }
        return view('cims/citizen_cards_batch', [
            'citizens' => $citizens,
            'systemName' => $this->data['SystemPreferences']['application_name'] ?? 'Municipal Government',
        ]);
    }

    public function reports()
    {
        $barangayId = (int) ($this->request->getGet('barangay_id') ?? 0);
        $reportService = new \App\Services\Cims\CimsReportService();
        return view('cims/reports', array_merge($this->data, [
            'title' => 'CIMS Demographic & Classification Reports',
            'barangays' => $this->registry->barangays(),
            'selectedBarangayId' => $barangayId > 0 ? $barangayId : null,
            'report' => $reportService->summary($barangayId > 0 ? $barangayId : null),
        ]));
    }

    public function exportReports()
    {
        $barangayId = (int) ($this->request->getGet('barangay_id') ?? 0);
        $rows = (new \App\Services\Cims\CimsReportService())->exportCsvRows($barangayId > 0 ? $barangayId : null);
        $stream = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            $escaped = array_map(static function ($value): string {
                $str = (string) $value;
                return $str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $str : $str;
            }, $row);
            fputcsv($stream, $escaped);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="cims-demographics-report-' . date('Y-m-d') . '.csv"')
            ->setBody($csv);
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
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $code)->countAllResults() > 0;
    }

    private function notFound()
    {
        return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'CIMS record not found.']));
    }
}
