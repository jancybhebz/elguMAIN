<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Models\Procurement\ProcurementSettingsModel;
use Throwable;

class PreferencesController extends BaseController
{
    private ProcurementSettingsModel $settingsModel;

    public function __construct()
    {
        $this->settingsModel = new ProcurementSettingsModel();
    }

    public function index()
    {
        $settings     = $this->settingsModel->getAll();
        $templatePath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'NGPA_PPMP_Template.xlsx';

        return view('procurement/preferences/index', array_merge($this->data, [
            'title'          => 'PPMP & APP Preferences',
            'settings'       => $settings,
            'hasTemplate'    => is_file($templatePath),
            'templateMtime'  => is_file($templatePath) ? date('Y-m-d H:i:s', filemtime($templatePath)) : null,
        ]));
    }

    public function save()
    {
        try {
            $post = $this->request->getPost();
            $post['require_market_scoping_file'] = ! empty($post['require_market_scoping_file']) ? '1' : '0';

            $actorId = (int) $this->session->get('userID');
            $this->settingsModel->saveSettings($post, $actorId > 0 ? $actorId : null);

            $this->session->setFlashdata('notif_success', 'PPMP & APP preferences saved successfully.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', 'Failed to save preferences: ' . $e->getMessage());
        }

        return redirect()->to(base_url('procurement/preferences'));
    }

    public function uploadTemplate()
    {
        try {
            $file = $this->request->getFile('ngpa_excel_template');
            if ($file === null || ! $file->isValid()) {
                throw new \RuntimeException('Please select a valid .xlsx template file.');
            }
            if (strtolower($file->getClientExtension()) !== 'xlsx') {
                throw new \RuntimeException('Template must be an .xlsx file.');
            }
            if ($file->getSizeByUnit('mb') > 10) {
                throw new \RuntimeException('Template file must not exceed 10 MB.');
            }

            $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'templates';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $file->move($dir, 'NGPA_PPMP_Template.xlsx', true);
            $this->session->setFlashdata('notif_success', 'Custom NGPA PPMP Excel template uploaded successfully.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }

        return redirect()->to(base_url('procurement/preferences#exports'));
    }
}
