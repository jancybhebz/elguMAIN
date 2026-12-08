<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Settings extends BaseController
{
    private const MODULE_PERMISSION_TABLES = [
        'cims' => ['label' => 'Citizen Information Management System', 'permissions' => 'cims_permissions', 'grants' => 'cims_role_permissions'],
        'hr_system' => ['label' => 'HR System', 'permissions' => 'hr_system_permissions', 'grants' => 'hr_system_role_permissions'],
        'business' => ['label' => 'Business Permits', 'permissions' => 'business_permissions', 'grants' => 'business_role_permissions'],
        'market' => ['label' => 'Public Market', 'permissions' => 'market_permissions', 'grants' => 'market_role_permissions'],
        'fleet' => ['label' => 'Fleet Management', 'permissions' => 'fleet_permissions', 'grants' => 'fleet_role_permissions'],
        'treasury' => ['label' => 'Treasury and Finance', 'permissions' => 'treasury_permissions', 'grants' => 'treasury_role_permissions'],
        'tdms' => ['label' => 'Transaction and Document Management', 'permissions' => 'tdms_permissions', 'grants' => 'tdms_role_permissions'],
        'waterworks' => ['label' => 'Waterworks', 'permissions' => 'waterworks_permissions', 'grants' => 'waterworks_role_permissions'],
        'miso' => ['label' => 'MISO Helpdesk & Ticketing', 'permissions' => 'miso_permissions', 'grants' => 'miso_role_permissions'],
        'procurement' => ['label' => 'Procurement (PPMP & APP)', 'permissions' => 'procurement_permissions', 'grants' => 'procurement_role_permissions'],
        'social_welfare' => ['label' => 'Social Welfare Assistance', 'permissions' => 'sw_permissions', 'grants' => 'sw_role_permissions'],
        'legislative' => ['label' => 'Legislative Information System (SB)', 'permissions' => 'legis_permissions', 'grants' => 'legis_role_permissions'],
        'wordpress' => ['label' => 'WordPress Portal Integration', 'permissions' => 'wp_permissions', 'grants' => 'wp_role_permissions'],
        'tts' => ['label' => 'Generative Voice TTS Studio', 'permissions' => 'tts_permissions', 'grants' => 'tts_role_permissions'],
    ];

    public function systemPreferences()
    {
        $offices = $this->ApplicationModel->getOffices();
        $hrModel = new \App\Models\HrSystemModel();
        $hrSchemaReady = $hrModel->hasEmployeeSchema();
        $hrEmployees = $hrSchemaReady ? $hrModel->getEmployees('', 'active') : [];
        $employeeNames = [];
        foreach ($hrEmployees as $employee) {
            $empNumber = (string) ($employee['empNumber'] ?? '');
            if ($empNumber !== '') {
                $employeeNames[$empNumber] = $this->formatHrEmployeeName($employee);
            }
        }
        foreach ($offices as &$office) {
            $headEmpNumber = trim((string) ($office['department_head_emp_number'] ?? ''));
            if ($headEmpNumber === '') {
                $office['department_head_name'] = '';
                continue;
            }
            if (! isset($employeeNames[$headEmpNumber]) && $hrSchemaReady) {
                $headEmployee = $hrModel->getEmployee($headEmpNumber);
                if ($headEmployee !== null) {
                    $employeeNames[$headEmpNumber] = $this->formatHrEmployeeName($headEmployee);
                }
            }
            $office['department_head_name'] = $employeeNames[$headEmpNumber] ?? $headEmpNumber;
        }
        unset($office);

        return view('pages/settings/system_preferences', array_merge($this->data, [
            'title' => 'System Preferences',
            'Offices' => $offices,
            'HrEmployees' => $hrEmployees,
            'HrSchemaReady' => $hrSchemaReady,
            'Barangays' => $this->ApplicationModel->getBarangays(),
            'emailSettings' => (new \App\Services\SystemMessagingSettings())->get('email'),
            'smsSettings' => (new \App\Services\SystemMessagingSettings())->get('sms'),
            'smsInbox' => session()->getFlashdata('sms_inbox') ?? [],
            'treasurySettings' => (new \App\Services\TreasuryService())->settings(),
            'treasuryTaxClasses' => (new \App\Services\TreasuryService())->taxClasses(),
            'tdmsSettings' => (new \App\Services\TransactionDocumentService())->settings(),
            'tdmsRequestTypes' => (new \App\Services\TransactionDocumentService())->requestTypes(),
            'tdmsDocumentTypes' => (new \App\Services\TransactionDocumentService())->documentTypes(),
            'ssoSettings' => (new \App\Services\SsoSettingsService())->get(),
            'maintenanceDiagnostics' => (new \App\Services\SystemMaintenanceService())->getDiagnostics(),
            'maintenanceLogs' => (new \App\Services\SystemMaintenanceService())->readRecentLogs(100),
            'AllUsers' => (new \App\Services\Tdms\OperationsPlatformService())->listUsers(),
            'pbxSettings' => (new \App\Models\PbxSettingModel())->getAllCached(),
            'pbxDepartmentMappings' => (new \App\Models\PbxDepartmentMappingModel())->orderBy('office_code', 'ASC')->findAll(),
            'pbxUserExtensions' => (new \App\Models\PbxUserExtensionModel())->listWithUsers(),
            'pbxTtsPrompts' => (new \App\Models\PbxTtsPromptModel())->orderBy('id', 'DESC')->findAll(),
            'ttsStudioVoices' => $this->loadTtsStudioVoices(),
            'ttsStudioGenerations' => $this->loadTtsStudioGenerations(),
            'uiThemePresets' => (new \App\Services\UiThemeService())->getBuiltInPresets(),
            'uiThemeResolved' => (new \App\Services\UiThemeService())->resolveFromPreferences($this->data['SystemPreferences'] ?? []),
        ]));
    }

    public function saveTreasurySettings()
    {
        try {
            (new \App\Services\TreasuryService())->saveSettings($this->request->getPost());
            session()->setFlashdata('notif_success', 'Treasury settings saved.');
        } catch (\Throwable $error) {
            session()->setFlashdata('notif_error', $error->getMessage());
        }
        return redirect()->to(base_url('system-preferences') . '#treasury-finance-panel');
    }

    public function saveTreasuryTaxClass()
    {
        try {
            (new \App\Services\TreasuryService())->saveTaxClass($this->request->getPost(), (int) $this->request->getPost('id'));
            session()->setFlashdata('notif_success', 'Tax class saved.');
        } catch (\Throwable $error) {
            session()->setFlashdata('notif_error', $error->getMessage());
        }
        return redirect()->to(base_url('system-preferences') . '#treasury-finance-panel');
    }

    public function saveTdmsSettings()
    {
        try { (new \App\Services\TransactionDocumentService())->saveSettings($this->request->getPost()); session()->setFlashdata('notif_success', 'Transaction and Document settings saved.'); }
        catch (\Throwable $error) { session()->setFlashdata('notif_error', $error->getMessage()); }
        return redirect()->to(base_url('system-preferences') . '#tdms-settings');
    }

    public function saveTdmsType(string $kind)
    {
        try { (new \App\Services\TransactionDocumentService())->saveType($kind,(int)$this->request->getPost('id'),(string)$this->request->getPost('name'),$this->request->getPost('active')==='1',(int)session()->get('userID'));session()->setFlashdata('notif_success',ucfirst($kind).' type saved.'); }
        catch (\Throwable $error) { session()->setFlashdata('notif_error',$error->getMessage()); }
        return redirect()->to(base_url('system-preferences').'#tdms-settings');
    }

    public function deleteTdmsType(string $kind,int $id)
    {
        try {$result=(new \App\Services\TransactionDocumentService())->deleteType($kind,$id,(int)session()->get('userID'));session()->setFlashdata('notif_success',$result==='deactivated'?'Type is in use and was deactivated.':'Type deleted.');}
        catch (\Throwable $error) { session()->setFlashdata('notif_error',$error->getMessage()); }
        return redirect()->to(base_url('system-preferences').'#tdms-settings');
    }

    public function saveEmailSettings()
    {
        $data = $this->request->getPost();
        $provider = (string) ($data['provider'] ?? 'custom');
        if (! in_array($provider, ['gmail', 'office365', 'custom'], true)) return $this->settingsError('Select a supported email provider.', 'smtp-email');
        $auth = (string) ($data['auth'] ?? 'authlogin');
        if (! in_array($auth, ['authlogin', 'xoauth2'], true)) return $this->settingsError('Select a supported SMTP authentication method.', 'smtp-email');
        if ($auth === 'xoauth2' && ! in_array($provider, ['gmail', 'office365'], true)) return $this->settingsError('XOAUTH2 requires Gmail or Office 365 as the OAuth provider.', 'smtp-email');
        $savedEmail = (new \App\Services\SystemMessagingSettings())->get('email');
        $settings = [
            'host' => trim((string) ($data['host'] ?? '')),
            'port' => (int) ($data['port'] ?? 0),
            'encryption' => (string) ($data['encryption'] ?? ''),
            'auth' => $auth,
            'username' => trim((string) ($data['username'] ?? '')),
            'from_email' => trim((string) ($data['from_email'] ?? '')),
            'from_name' => trim((string) ($data['from_name'] ?? '')),
            'password' => (string) ($data['password'] ?? ''),
            'redirect_uri' => site_url('system-preferences/email/oauth-callback'),
        ];
        if (filter_var($settings['from_email'], FILTER_VALIDATE_EMAIL) === false
            || $settings['username'] === ''
            || ($auth === 'xoauth2' && filter_var($settings['username'], FILTER_VALIDATE_EMAIL) === false)
            || $settings['from_name'] === ''
            || $settings['host'] === '' || $settings['port'] < 1 || $settings['port'] > 65535
            || ! in_array($settings['encryption'], ['tls', 'ssl', 'none'], true)) {
            return $this->settingsError('Check the mail host, port, encryption, sender, and mailbox credentials.', 'smtp-email');
        }
        if ($auth === 'authlogin' && $settings['password'] === '' && (empty($savedEmail['password']) || ($savedEmail['provider'] ?? '') !== $provider)) {
            return $this->settingsError('Enter the SMTP Secret Password.', 'smtp-email');
        }
        (new \App\Services\SystemMessagingSettings())->save('email', $provider, $settings);
        session()->setFlashdata('notif_success', 'Email provider settings saved.');
        return redirect()->to(base_url('system-preferences') . '#smtp-email');
    }

    public function connectEmailOAuth()
    {
        try {
            $settings = (new \App\Services\SystemMessagingSettings())->get('email');
            if (! in_array($settings['provider'] ?? '', ['gmail', 'office365'], true) || ! in_array($settings['auth'] ?? '', ['xoauth2', 'oauth'], true)) {
                throw new \RuntimeException('Save Gmail or Office 365 settings with XOAUTH2 authentication first.');
            }
            $clientId = (string) ($settings['client_id'] ?? env('EMAIL_OAUTH_CLIENT_ID', ''));
            $clientSecret = (string) ($settings['client_secret'] ?? env('EMAIL_OAUTH_CLIENT_SECRET', ''));
            if ($clientId === '' || $clientSecret === '') {
                throw new \RuntimeException('OAuth client credentials are not configured.');
            }
            $state = bin2hex(random_bytes(32));
            session()->set('email_oauth_state', $state);
            $url = (new \App\Services\SmtpDeliveryService())->authorizationUrl($settings['provider'], $clientId, $clientSecret, $settings['redirect_uri'], $state);
            return redirect()->to($url);
        } catch (\Throwable $error) { return $this->settingsError($error->getMessage(), 'smtp-email'); }
    }

    public function emailOAuthCallback()
    {
        $expected = (string) session()->get('email_oauth_state');
        session()->remove('email_oauth_state');
        if ($expected === '' || ! hash_equals($expected, (string) $this->request->getGet('state'))) return $this->settingsError('Email authorization state validation failed.', 'smtp-email');
        try {
            $store = new \App\Services\SystemMessagingSettings();
            $settings = $store->get('email');
            if ($this->request->getGet('error')) throw new \RuntimeException('Email provider authorization was declined.');
            $clientId = (string) ($settings['client_id'] ?? env('EMAIL_OAUTH_CLIENT_ID', ''));
            $clientSecret = (string) ($settings['client_secret'] ?? env('EMAIL_OAUTH_CLIENT_SECRET', ''));
            $tokens = (new \App\Services\SmtpDeliveryService())->exchangeCode($settings['provider'], $clientId, $clientSecret, $settings['redirect_uri'], (string) $this->request->getGet('code'));
            $store->save('email', $settings['provider'], array_merge($settings, $tokens));
            session()->setFlashdata('notif_success', 'Email account connected.');
            return redirect()->to(base_url('system-preferences') . '#smtp-email');
        } catch (\Throwable $error) { return $this->settingsError($error->getMessage(), 'smtp-email'); }
    }

    public function testEmail()
    {
        $to = trim((string) $this->request->getPost('recipient'));
        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) return $this->settingsError('Enter a valid test recipient address.', 'smtp-email');
        try {
            $settings = (new \App\Services\SystemMessagingSettings())->get('email');
            if (empty($settings['provider'])) throw new \RuntimeException('Save an email provider first.');
            (new \App\Services\SmtpDeliveryService())->send($settings, $to, 'eLGU SMTP connectivity test', 'This test message confirms that system email delivery is configured.');
            session()->setFlashdata('notif_success', 'Test email sent to ' . $to . '.');
        } catch (\Throwable) { return $this->settingsError('Email test failed. Verify the SMTP settings and mailbox authorization.', 'smtp-email'); }
        return redirect()->to(base_url('system-preferences') . '#smtp-email');
    }

    public function saveSmsSettings()
    {
        $url = trim((string) $this->request->getPost('api_url'));
        $host = parse_url($url, PHP_URL_HOST);
        if (! is_string($host) || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            || filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false
            || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) return $this->settingsError('Use a Huawei modem URL with a private IPv4 address.', 'sms-settings');
        $current = (new \App\Services\SystemMessagingSettings())->get('sms');
        $settings = ['api_url' => $url, 'username' => trim((string) $this->request->getPost('username')), 'password' => (string) $this->request->getPost('password')];
        if ($settings['password'] === '') $settings['password'] = (string) ($current['password'] ?? '');
        if ($settings['username'] === '' || $settings['password'] === '') return $this->settingsError('Enter the modem username and password.', 'sms-settings');
        (new \App\Services\SystemMessagingSettings())->save('sms', 'huawei', $settings);
        session()->setFlashdata('notif_success', 'Huawei SMS settings saved.');
        return redirect()->to(base_url('system-preferences') . '#sms-settings');
    }

    public function testSmsConnection()
    {
        try { (new \App\Services\HuaweiSmsGateway())->health((new \App\Services\SystemMessagingSettings())->get('sms')); session()->setFlashdata('notif_success', 'Huawei modem connection succeeded.'); }
        catch (\Throwable) { return $this->settingsError('Huawei connection test failed. Verify that the modem is reachable and the credentials are correct.', 'sms-settings'); }
        return redirect()->to(base_url('system-preferences') . '#sms-settings');
    }

    public function sendTestSms()
    {
        $number = trim((string) $this->request->getPost('recipient'));
        if (preg_match('/\A\+?[0-9]{7,18}\z/', $number) !== 1) return $this->settingsError('Enter a valid test mobile number.', 'sms-settings');
        try { (new \App\Services\HuaweiSmsGateway())->send((new \App\Services\SystemMessagingSettings())->get('sms'), $number, 'eLGU SMS connectivity test'); session()->setFlashdata('notif_success', 'Test SMS sent to ' . $number . '.'); }
        catch (\Throwable) { return $this->settingsError('SMS test failed. Verify the Huawei connection, SIM, and recipient number.', 'sms-settings'); }
        return redirect()->to(base_url('system-preferences') . '#sms-settings');
    }

    public function receiveSms()
    {
        try { session()->setFlashdata('sms_inbox', (new \App\Services\HuaweiSmsGateway())->inbox((new \App\Services\SystemMessagingSettings())->get('sms'))); session()->setFlashdata('notif_success', 'Huawei inbox retrieved.'); }
        catch (\Throwable) { return $this->settingsError('Inbox retrieval failed. Verify the Huawei connection and modem inbox.', 'sms-settings'); }
        return redirect()->to(base_url('system-preferences') . '#sms-settings');
    }

    public function saveSsoSettings()
    {
        try {
            (new \App\Services\SsoSettingsService())->save($this->request->getPost());
            session()->setFlashdata('notif_success', 'SSO login settings saved.');
        } catch (\Throwable $error) {
            return $this->settingsError($error->getMessage(), 'sso-login');
        }

        return redirect()->to(base_url('system-preferences') . '#sso-login');
    }

    public function fetchSsoMetadata()
    {
        try {
            $service = new \App\Services\SsoSettingsService();
            $current = $service->get();
            $url = trim((string) $this->request->getPost('metadata_url'));
            $imported = $service->fetchMetadataFromUrl($url);

            $merged = array_merge($current, $imported, [
                'enabled'      => $this->request->getPost('enabled') !== null ? ! empty($this->request->getPost('enabled')) : ! empty($current['enabled']),
                'provider'     => (string) ($this->request->getPost('provider') ?? $current['provider']),
                'button_label' => (string) ($this->request->getPost('button_label') ?? $current['button_label']),
                'sp_entity_id' => (string) ($this->request->getPost('sp_entity_id') ?? $current['sp_entity_id']),
                'metadata_url' => $url,
            ]);

            $service->save($merged);
            session()->setFlashdata('notif_success', 'Federation metadata imported from Identity Provider.');
        } catch (\Throwable $error) {
            return $this->settingsError($error->getMessage(), 'sso-login');
        }

        return redirect()->to(base_url('system-preferences') . '#sso-login');
    }

    private function settingsError(string $message, string $tab)
    {
        session()->setFlashdata('notif_error', $message);
        return redirect()->to(base_url('system-preferences') . '#' . $tab);
    }

    public function createBarangay()
    {
        $data = $this->request->getPost();
        if (! $this->validateBarangay($data)) {
            return redirect()->to(base_url('system-preferences') . '#barangays')->withInput();
        }
        if ($this->ApplicationModel->createBarangay($data)) {
            session()->setFlashdata('notif_success', 'Barangay created.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be created.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    public function updateBarangay()
    {
        $data = $this->request->getPost();
        $id = (int) ($data['barangayID'] ?? 0);
        if ($id < 1 || $this->ApplicationModel->getBarangay($id) === null) {
            session()->setFlashdata('notif_error', 'Barangay was not found.');
            return redirect()->to(base_url('system-preferences') . '#barangays');
        }
        if (! $this->validateBarangay($data, $id)) {
            return redirect()->to(base_url('system-preferences') . '#barangays')->withInput();
        }
        if ($this->ApplicationModel->updateBarangay($data)) {
            session()->setFlashdata('notif_success', 'Barangay updated.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be updated.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    public function deleteBarangay($barangayID)
    {
        if (! ctype_digit((string) $barangayID) || $this->ApplicationModel->getBarangay((int) $barangayID) === null) {
            session()->setFlashdata('notif_error', 'Barangay was not found.');
            return redirect()->to(base_url('system-preferences') . '#barangays');
        }
        if ($this->ApplicationModel->deleteBarangay((int) $barangayID)) {
            session()->setFlashdata('notif_success', 'Barangay removed, or deactivated because existing addresses use it.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be removed.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    private function validateBarangay(array $data, int $exceptID = 0): bool
    {
        $rules = [
            'barangayName' => 'required|max_length[120]',
            'barangayCode' => 'permit_empty|max_length[30]|regex_match[/\\A[0-9A-Za-z._-]+\\z/]',
            'barangayStatus' => 'required|in_list[active,inactive]',
        ];
        if (! $this->validateData($data, $rules)) {
            session()->setFlashdata('notif_error', implode(' ', $this->validator->getErrors()));
            return false;
        }
        if ($this->ApplicationModel->barangayExists((string) $data['barangayName'], (string) ($data['barangayCode'] ?? ''), $exceptID)) {
            session()->setFlashdata('notif_error', 'Barangay name and PSGC code must be unique.');
            return false;
        }
        return true;
    }

    public function createOffice()
    {
        if (! $this->validate([
            'officeName'               => 'required|max_length[150]|is_unique[offices.office_name]',
            'responsibilityCenterCode' => 'permit_empty|max_length[50]',
            'departmentHead'           => 'permit_empty|max_length[50]',
            'officeStatus'             => 'required|in_list[active,inactive]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences') . '#offices')->withInput();
        }
        if (! $this->validateDepartmentHead((string) $this->request->getPost('departmentHead'))) {
            return redirect()->to(base_url('system-preferences') . '#offices')->withInput();
        }

        if ($this->ApplicationModel->createOffice($this->request->getPost())) {
            session()->setFlashdata('notif_success', 'Office created.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be created.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function updateOffice()
    {
        $officeID = (int) $this->request->getPost('officeID');
        if (! $this->validate([
            'officeID'                 => 'required|is_natural_no_zero|is_not_unique[offices.id]',
            'officeName'               => 'required|max_length[150]|is_unique[offices.office_name,id,' . $officeID . ']',
            'responsibilityCenterCode' => 'permit_empty|max_length[50]',
            'departmentHead'           => 'permit_empty|max_length[50]',
            'officeStatus'             => 'required|in_list[active,inactive]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences') . '#offices')->withInput();
        }
        if (! $this->validateDepartmentHead((string) $this->request->getPost('departmentHead'))) {
            return redirect()->to(base_url('system-preferences') . '#offices')->withInput();
        }

        if ($this->ApplicationModel->updateOffice($this->request->getPost())) {
            session()->setFlashdata('notif_success', 'Office updated.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be updated.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    private function validateDepartmentHead(string $departmentHead): bool
    {
        $departmentHead = trim($departmentHead);
        if ($departmentHead === '') {
            return true;
        }
        $hrModel = new \App\Models\HrSystemModel();
        if ($hrModel->hasEmployeeSchema() && $hrModel->getEmployee($departmentHead) === null) {
            session()->setFlashdata('notif_error', 'Selected department head was not found in HR System.');
            return false;
        }
        return true;
    }

    private function formatHrEmployeeName(array $employee): string
    {
        $name = trim(
            ($employee['surname'] ?? '') . ', '
            . ($employee['firstname'] ?? '') . ' '
            . ($employee['middleInitial'] ?? '') . ' '
            . ($employee['nameExtension'] ?? '')
        );
        return (string) preg_replace('/\s+/', ' ', trim($name, " \t\n\r\0\x0B,"));
    }

    public function deleteOffice($officeID)
    {
        if (! ctype_digit((string) $officeID) || $this->ApplicationModel->getOffice((int) $officeID) === null) {
            session()->setFlashdata('notif_error', 'Office was not found.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        if ($this->ApplicationModel->officeHasUsers((int) $officeID)) {
            session()->setFlashdata('notif_error', 'Reassign accounts before deleting this office.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        if ($this->ApplicationModel->deleteOffice((int) $officeID)) {
            session()->setFlashdata('notif_success', 'Office deleted.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be deleted.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function officeDetails(int $officeID)
    {
        $office = $this->ApplicationModel->getOffice($officeID);
        if ($office === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Department not found.']);
        }
        return $this->response->setJSON([
            'office'   => $office,
            'services' => $this->ApplicationModel->getOfficeServices($officeID),
            'users'    => $this->ApplicationModel->getOfficeUsers($officeID),
        ]);
    }

    public function saveOfficeService()
    {
        $officeID = (int) $this->request->getPost('office_id');
        if ($officeID < 1 || $this->ApplicationModel->getOffice($officeID) === null) {
            session()->setFlashdata('notif_error', 'Department not found.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        if (! $this->validate([
            'service_name'     => 'required|max_length[150]',
            'service_code'     => 'permit_empty|max_length[40]',
            'default_sla_days' => 'required|is_natural_no_zero',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        $this->ApplicationModel->saveOfficeService($this->request->getPost());
        session()->setFlashdata('notif_success', 'Department service saved.');
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function deleteOfficeService(int $serviceID)
    {
        $this->ApplicationModel->deleteOfficeService($serviceID);
        session()->setFlashdata('notif_success', 'Department service removed.');
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function assignOfficeUsers()
    {
        $officeID = (int) $this->request->getPost('office_id');
        $userIds = (array) $this->request->getPost('user_ids');
        if ($officeID < 1 || $this->ApplicationModel->getOffice($officeID) === null) {
            session()->setFlashdata('notif_error', 'Department not found.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        $this->ApplicationModel->assignOfficeUsers($officeID, $userIds);
        session()->setFlashdata('notif_success', 'Employees assigned to department.');
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function saveMaintenanceSettings()
    {
        $this->ApplicationModel->updateSystemPreferences([
            'maintenance_mode'    => $this->request->getPost('maintenance_mode') ? 1 : 0,
            'maintenance_message' => trim((string) $this->request->getPost('maintenance_message')) ?: 'System is currently undergoing scheduled maintenance.',
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        session()->setFlashdata('notif_success', 'Maintenance settings updated.');
        return redirect()->to(base_url('system-preferences') . '#maintenance');
    }

    public function createBackup()
    {
        try {
            $file = (new \App\Services\SystemMaintenanceService())->createBackup();
            session()->setFlashdata('notif_success', 'Database backup created: ' . $file);
        } catch (\Throwable $e) {
            session()->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('system-preferences') . '#maintenance');
    }

    public function restoreBackup()
    {
        try {
            $file = (string) $this->request->getPost('backup_file');
            (new \App\Services\SystemMaintenanceService())->restoreBackup($file);
            session()->setFlashdata('notif_success', 'Database restored from ' . basename($file));
        } catch (\Throwable $e) {
            session()->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('system-preferences') . '#maintenance');
    }

    public function clearCache()
    {
        $count = (new \App\Services\SystemMaintenanceService())->clearCache();
        session()->setFlashdata('notif_success', "Cleared {$count} cache file(s).");
        return redirect()->to(base_url('system-preferences') . '#maintenance');
    }

    public function clearSessions()
    {
        $count = (new \App\Services\SystemMaintenanceService())->clearExpiredSessions();
        session()->setFlashdata('notif_success', "Cleared {$count} expired session file(s).");
        return redirect()->to(base_url('system-preferences') . '#maintenance');
    }

    public function saveSystemPreferences()
    {
        if (! $this->validate([
            'applicationName' => 'required|max_length[150]',
            'versionNumber'   => 'required|max_length[30]|regex_match[/\\A[a-zA-Z0-9][a-zA-Z0-9.+_-]*\\z/]',
            'footerText'      => 'permit_empty|max_length[500]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences'))->withInput();
        }

        $current = $this->ApplicationModel->getSystemPreferences();
        $logo = $this->request->getFile('applicationLogo');
        $newLogoPath = null;
        $newFaviconPath = null;
        $createdFiles = [];

        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $logo->isValid() || $logo->hasMoved() || $logo->getSize() > 2 * 1024 * 1024) {
                session()->setFlashdata('notif_error', 'Choose a valid image no larger than 2 MB.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $imageInfo = @getimagesize($logo->getTempName());
            $allowedMimeTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
            if ($imageInfo === false || ! in_array($imageInfo['mime'] ?? '', $allowedMimeTypes, true)
                || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 5000 || $imageInfo[1] > 5000) {
                session()->setFlashdata('notif_error', 'Logo must be a PNG, JPEG, GIF, or WebP image no larger than 5000 × 5000 pixels.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $sourceData = @file_get_contents($logo->getTempName());
            $source = is_string($sourceData) ? @imagecreatefromstring($sourceData) : false;
            if ($source === false) {
                session()->setFlashdata('notif_error', 'The selected logo could not be processed.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $uploadDirectory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'system';
            if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
                imagedestroy($source);
                session()->setFlashdata('notif_error', 'Logo storage is unavailable.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            try {
                $filename = bin2hex(random_bytes(16));
            } catch (\Throwable $exception) {
                imagedestroy($source);
                session()->setFlashdata('notif_error', 'A secure filename could not be generated.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $logoFile = $uploadDirectory . DIRECTORY_SEPARATOR . $filename . '.png';
            $faviconFile = $uploadDirectory . DIRECTORY_SEPARATOR . $filename . '-favicon.png';
            if (! @imagepng($source, $logoFile, 6)) {
                imagedestroy($source);
                @unlink($logoFile);
                session()->setFlashdata('notif_error', 'The logo could not be saved.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }
            $createdFiles[] = $logoFile;

            $favicon = imagecreatetruecolor(64, 64);
            imagealphablending($favicon, false);
            imagesavealpha($favicon, true);
            $transparent = imagecolorallocatealpha($favicon, 255, 255, 255, 127);
            imagefill($favicon, 0, 0, $transparent);
            $scale = min(64 / imagesx($source), 64 / imagesy($source));
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));
            imagecopyresampled($favicon, $source, (64 - $width) >> 1, (64 - $height) >> 1, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $faviconSaved = @imagepng($favicon, $faviconFile, 6);
            imagedestroy($source);
            imagedestroy($favicon);
            if (! $faviconSaved) {
                @unlink($logoFile);
                session()->setFlashdata('notif_error', 'The favicon could not be generated.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }
            $createdFiles[] = $faviconFile;
            $newLogoPath = 'uploads/system/' . $filename . '.png';
            $newFaviconPath = 'uploads/system/' . $filename . '-favicon.png';
        }

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'application_name'    => trim((string) $this->request->getPost('applicationName')),
            'version_number'      => trim((string) $this->request->getPost('versionNumber')),
            'footer_text'         => trim((string) $this->request->getPost('footerText')),
            'lgu_name'            => trim((string) $this->request->getPost('lguName')) ?: 'Municipal Government of Paete',
            'municipality_name'   => trim((string) $this->request->getPost('municipalityName')) ?: 'Paete',
            'province'            => trim((string) $this->request->getPost('province')) ?: 'Laguna',
            'region'              => trim((string) $this->request->getPost('region')) ?: 'Region IV-A (CALABARZON)',
            'official_address'    => trim((string) $this->request->getPost('officialAddress')),
            'contact_information' => trim((string) $this->request->getPost('contactInformation')),
            'official_email'      => trim((string) $this->request->getPost('officialEmail')),
            'website'             => trim((string) $this->request->getPost('website')),
            'system_abbreviation' => trim((string) $this->request->getPost('systemAbbreviation')) ?: 'eLGU-Paete',
            'default_timezone'    => trim((string) $this->request->getPost('defaultTimezone')) ?: 'Asia/Manila',
            'date_format'         => trim((string) $this->request->getPost('dateFormat')) ?: 'Y-m-d',
            'time_format'         => trim((string) $this->request->getPost('timeFormat')) ?: 'h:i A',
            'default_language'    => trim((string) $this->request->getPost('defaultLanguage')) ?: 'en',
            'logo_path'           => $newLogoPath ?? $current['logo_path'],
            'favicon_path'        => $newFaviconPath ?? $current['favicon_path'],
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        if (! $updated) {
            foreach ($createdFiles as $createdFile) {
                @unlink($createdFile);
            }
            session()->setFlashdata('notif_error', 'System preferences could not be saved.');
            return redirect()->to(base_url('system-preferences'))->withInput();
        }

        if ($newLogoPath !== null) {
            foreach ([$current['logo_path'], $current['favicon_path']] as $oldPath) {
                if (is_string($oldPath) && preg_match('/\Auploads\/system\/[a-f0-9]{32}(?:-favicon)?\.png\z/', $oldPath) === 1) {
                    $oldFile = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldPath);
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }
        }

        session()->setFlashdata('notif_success', 'System preferences saved.');
        return redirect()->to(base_url('system-preferences'));
    }

    public function createRole()
    {
        if (! $this->validate(['inputRoleName' => 'required|max_length[100]|is_unique[user_role.role_name]'])) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $createRole = $this->ApplicationModel->createRole($this->request->getPost(null));
        if ($createRole) {
            session()->setFlashdata('notif_success', '<b>Successfully created role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function updateRole()
    {
        $roleID = (int) $this->request->getPost('roleID');
        if (! $this->validate([
            'roleID'       => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'inputRoleName' => 'required|max_length[100]|is_unique[user_role.role_name,id,' . $roleID . ']',
        ])) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $updateRole = $this->ApplicationModel->updateRole($this->request->getPost(null));
        if ($updateRole) {
            session()->setFlashdata('notif_success', '<b>Successfully update role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function deleteRole($roleID)
    {
        if (! ctype_digit((string) $roleID) || (int) $roleID === 1) {
            return redirect()->to(base_url('users'));
        }
        $deleteRole = $this->ApplicationModel->deleteRole($roleID);
        if ($deleteRole) {
            session()->setFlashdata('notif_success', '<b>Successfully deleted role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to delete role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    private function validateSelectedRoles(): ?array
    {
        $rawRoles = $this->request->getPost('inputRoles');
        if ($rawRoles === null || $rawRoles === []) {
            $rawRoles = $this->request->getPost('inputRole');
        }

        $roleIds = $this->ApplicationModel->normalizeRoleIds($rawRoles);
        if ($roleIds === []) {
            return null;
        }

        $validCount = db_connect()->table('user_role')
            ->whereIn('id', $roleIds)
            ->countAllResults();

        return $validCount === count($roleIds) ? $roleIds : null;
    }

    private function validateUserEmployeeNumber(string $empNumber): bool
    {
        $empNumber = trim($empNumber);
        if ($empNumber === '') {
            return true;
        }

        $hrModel = new \App\Models\HrSystemModel();
        if ($hrModel->hasEmployeeSchema() && $hrModel->getEmployee($empNumber) === null) {
            session()->setFlashdata('notif_error', 'Selected HR System employee was not found.');
            return false;
        }

        return true;
    }

    public function createUser()
    {
        $newPassword = $this->request->getPost('inputPassword');
        if (! is_string($newPassword) || strlen($newPassword) > 72) {
            session()->setFlashdata('notif_error', 'Password must be between 12 and 72 bytes.');
            return redirect()->to(base_url('users'))->withInput();
        }
        if (! $this->validate([
            'inputFullname'  => 'required|max_length[255]',
            'inputEmpNumber' => 'permit_empty|max_length[50]',
            'inputUsername'  => 'required|valid_email|max_length[255]|is_unique[users.username]',
            'inputPassword'  => 'required|min_length[12]|max_length[72]',
            'inputOffice'    => 'required|is_natural_no_zero|is_not_unique[offices.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $empNumber = trim((string) $this->request->getPost('inputEmpNumber'));
        if (! $this->validateUserEmployeeNumber($empNumber)) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $roleIds = $this->validateSelectedRoles();
        if ($roleIds === null) {
            session()->setFlashdata('notif_error', 'Choose at least one valid role.');
            return redirect()->to(base_url('users'))->withInput();
        }
        $office = $this->ApplicationModel->getOffice((int) $this->request->getPost('inputOffice'));
        if ($office === null || $office['status'] !== 'active') {
            session()->setFlashdata('notif_error', 'Choose an active office for this account.');
            return redirect()->to(base_url('users'))->withInput();
        }
        $postData = $this->request->getPost(null, FILTER_UNSAFE_RAW);
        $postData['inputEmpNumber'] = $empNumber;
        $postData['inputRoles'] = $roleIds;
        $postData['inputRole'] = $roleIds[0];
        $createUser = $this->ApplicationModel->createUser($postData);
        if ($createUser) {
            session()->setFlashdata('notif_success', '<b>Successfully added new user</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to add new user</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function users()
    {
        $hrModel = new \App\Models\HrSystemModel();
        $hrEmployees = [];
        if ($hrModel->hasEmployeeSchema()) {
            foreach ($hrModel->getEmployees('', 'active') as $employee) {
                $empNumber = trim((string) ($employee['empNumber'] ?? ''));
                if ($empNumber === '') {
                    continue;
                }
                $hrEmployees[] = [
                    'empNumber'  => $empNumber,
                    'name'       => $this->formatHrEmployeeName($employee),
                    'position'   => trim((string) ($employee['positionDesc'] ?? '')),
                    'department' => trim((string) ($employee['department'] ?? '')),
                ];
            }
        }

        $roles = $this->ApplicationModel->getUserRole();
        $data = array_merge($this->data, [
            'title'       => 'Users Page',
            'Users'       => $this->ApplicationModel->getUser(),
            'UserRole'    => $roles,
            'RoleModules' => $this->assignedModulesByRole($roles),
            'Offices'     => $this->ApplicationModel->getOffices(true),
            'HrEmployees' => $hrEmployees,
        ]);
        return view('pages/settings/users', $data);
    }

    /** @param array<int, array<string, mixed>> $roles
     *  @return array<int, list<string>>
     */
    private function assignedModulesByRole(array $roles): array
    {
        $db = db_connect();
        $roleIds = array_values(array_filter(array_map(static fn (array $role): int => (int) ($role['id'] ?? 0), $roles)));
        $modulesByRole = array_fill_keys($roleIds, []);
        $administratorRoleIds = [];
        foreach ($roles as $role) {
            if (\App\Filters\RoleFilter::normalizeRole((string) ($role['role_name'] ?? '')) === 'administrator') {
                $administratorRoleIds[] = (int) $role['id'];
            }
        }

        foreach (self::MODULE_PERMISSION_TABLES as $module) {
            if (! $db->tableExists($module['permissions']) || ! $db->tableExists($module['grants'])) {
                continue;
            }

            foreach ($administratorRoleIds as $roleId) {
                $modulesByRole[$roleId][] = $module['label'];
            }

            $nonAdminRoleIds = array_values(array_diff($roleIds, $administratorRoleIds));
            if ($nonAdminRoleIds === []) {
                continue;
            }

            $query = $db->table($module['grants'] . ' rp')
                ->select('rp.role_id')
                ->join($module['permissions'] . ' perms', 'perms.id = rp.permission_id')
                ->whereIn('rp.role_id', $nonAdminRoleIds)
                ->groupBy('rp.role_id')
                ->get()
                ->getResultArray();

            foreach ($query as $grant) {
                $roleId = (int) $grant['role_id'];
                if (array_key_exists($roleId, $modulesByRole)) {
                    $modulesByRole[$roleId][] = $module['label'];
                }
            }
        }

        return $modulesByRole;
    }

    public function userProfile($userID)
    {
        if (! ctype_digit((string) $userID) || (int) $userID < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $user = $this->ApplicationModel->getUserProfile((int) $userID);
        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('pages/settings/user_profile', array_merge($this->data, [
            'title' => 'User profile',
            'user' => $user,
            'UserRole' => $this->ApplicationModel->getUserRole(),
            'Offices' => $this->ApplicationModel->getOffices(true),
        ]));
    }

    public function saveUserProfile($userID)
    {
        $userID = (int) $userID;
        $current = $this->ApplicationModel->getUserProfile($userID);
        if ($userID < 1 || $current === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $password = $this->request->getPost('inputPassword');
        if ($password !== null && (! is_string($password) || strlen($password) > 72)) {
            session()->setFlashdata('notif_error', 'Password must be at most 72 bytes.');
            return redirect()->to(base_url('users/profile/' . $userID))->withInput();
        }
        if (! $this->validate([
            'inputFullname' => 'required|max_length[255]',
            'inputUsername' => 'required|valid_email|max_length[255]|is_unique[users.username,id,' . $userID . ']',
            'inputPassword' => 'permit_empty|min_length[12]|max_length[72]',
            'inputOffice' => 'required|is_natural_no_zero|is_not_unique[offices.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validator->getErrors()));
            return redirect()->to(base_url('users/profile/' . $userID))->withInput();
        }

        $roleIds = $this->validateSelectedRoles();
        if ($roleIds === null) {
            session()->setFlashdata('notif_error', 'Choose at least one valid role.');
            return redirect()->to(base_url('users/profile/' . $userID))->withInput();
        }

        $office = $this->ApplicationModel->getOffice((int) $this->request->getPost('inputOffice'));
        if ($office === null || $office['status'] !== 'active') {
            session()->setFlashdata('notif_error', 'Choose an active office for this account.');
            return redirect()->to(base_url('users/profile/' . $userID))->withInput();
        }

        $photo = $this->request->getFile('profilePhoto');
        $newPhotoPath = null;
        $newPhotoFile = null;
        if ($photo !== null && $photo->getError() !== UPLOAD_ERR_NO_FILE) {
            $imageInfo = $photo->isValid() && ! $photo->hasMoved() && $photo->getSize() <= 2 * 1024 * 1024
                ? @getimagesize($photo->getTempName())
                : false;
            $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if ($imageInfo === false || ! isset($extensions[$mime]) || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 3000 || $imageInfo[1] > 3000) {
                session()->setFlashdata('notif_error', 'Choose a valid JPEG, PNG, or WebP photo no larger than 2 MB or 3000 × 3000 pixels.');
                return redirect()->to(base_url('users/profile/' . $userID))->withInput();
            }

            $directory = WRITEPATH . 'user-profile-photos';
            if (! is_dir($directory) && ! mkdir($directory, 0750, true) && ! is_dir($directory)) {
                session()->setFlashdata('notif_error', 'Profile photo storage is unavailable.');
                return redirect()->to(base_url('users/profile/' . $userID))->withInput();
            }
            try {
                $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            } catch (\Throwable $exception) {
                session()->setFlashdata('notif_error', 'A secure profile photo name could not be generated.');
                return redirect()->to(base_url('users/profile/' . $userID))->withInput();
            }
            try {
                $photo->move($directory, $filename);
            } catch (\Throwable $exception) {
                session()->setFlashdata('notif_error', 'The profile photo could not be saved.');
                return redirect()->to(base_url('users/profile/' . $userID))->withInput();
            }
            $newPhotoPath = 'user-profile-photos/' . $filename;
            $newPhotoFile = $directory . DIRECTORY_SEPARATOR . $filename;
        }

        $data = [
            'userID' => $userID,
            'inputFullname' => trim((string) $this->request->getPost('inputFullname')),
            'inputUsername' => trim((string) $this->request->getPost('inputUsername')),
            'inputPassword' => (string) ($password ?? ''),
            'inputRoles' => $roleIds,
            'inputRole' => $roleIds[0],
            'inputOffice' => (int) $this->request->getPost('inputOffice'),
        ];
        if ($newPhotoPath !== null) {
            $data['profile_photo_path'] = $newPhotoPath;
        }

        if (! $this->ApplicationModel->updateUser($data)) {
            if ($newPhotoFile !== null) {
                @unlink($newPhotoFile);
            }
            session()->setFlashdata('notif_error', 'User profile could not be saved.');
            return redirect()->to(base_url('users/profile/' . $userID))->withInput();
        }

        if ($newPhotoPath !== null && is_string($current['profile_photo_path'] ?? null)) {
            $this->deleteStoredProfilePhoto($current['profile_photo_path']);
        }
        session()->setFlashdata('notif_success', 'User profile saved.');
        return redirect()->to(base_url('users/profile/' . $userID));
    }

    public function userProfilePhoto($userID)
    {
        if (! ctype_digit((string) $userID) || (int) $userID < 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $user = $this->ApplicationModel->getUserProfile((int) $userID);
        $relativePath = $user['profile_photo_path'] ?? '';
        if (! is_string($relativePath) || preg_match('/\Auser-profile-photos\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $relativePath) !== 1) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $file = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        if (! is_file($file)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $mime = mime_content_type($file);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($file));
    }

    private function deleteStoredProfilePhoto(string $relativePath): void
    {
        if (preg_match('/\Auser-profile-photos\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/', $relativePath) !== 1) {
            return;
        }
        $file = WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function modulePermissionCatalog(int $roleID): array
    {
        $db = db_connect();
        $catalog = [];
        foreach (self::MODULE_PERMISSION_TABLES as $key => $module) {
            if (! $db->tableExists($module['permissions']) || ! $db->tableExists($module['grants'])) {
                continue;
            }
            $permissions = $db->table($module['permissions'])->orderBy('permission_code', 'ASC')->get()->getResultArray();
            $grantedIds = array_map('intval', array_column(
                $db->table($module['grants'])->select('permission_id')->where('role_id', $roleID)->get()->getResultArray(),
                'permission_id'
            ));
            foreach ($permissions as &$permission) {
                $permission['display_label'] = $permission['permission_label'] ?? $permission['description'] ?? $permission['permission_code'];
                $permission['granted'] = in_array((int) $permission['id'], $grantedIds, true);
            }
            unset($permission);
            $catalog[$key] = ['label' => $module['label'], 'permissions' => $permissions];
        }
        return $catalog;
    }

    public function saveRoleModulePermissions()
    {
        $roleID = (int) $this->request->getPost('role_id');
        $role = $this->ApplicationModel->getUserRole($roleID);
        if ($roleID < 1 || $role === null) {
            session()->setFlashdata('notif_error', 'Choose a valid role.');
            return redirect()->to(base_url('users'));
        }

        $posted = $this->request->getPost('module_permissions');
        $posted = is_array($posted) ? $posted : [];
        $db = db_connect();
        $db->transBegin();
        try {
            foreach (self::MODULE_PERMISSION_TABLES as $key => $module) {
                if (! $db->tableExists($module['permissions']) || ! $db->tableExists($module['grants'])) {
                    continue;
                }
                $permissions = $db->table($module['permissions'])->get()->getResultArray();
                $validIds = array_map('intval', array_column($permissions, 'id'));
                $selected = is_array($posted[$key] ?? null) ? array_map('intval', $posted[$key]) : [];
                $selected = array_values(array_unique(array_intersect($selected, $validIds)));

                $selectedCodes = array_column(array_filter($permissions, static fn (array $row): bool => in_array((int) $row['id'], $selected, true)), 'permission_code');
                foreach ($permissions as $permission) {
                    $code = (string) $permission['permission_code'];
                    if (str_ends_with($code, '.manage')) {
                        $viewCode = substr($code, 0, -strlen('.manage')) . '.view';
                        if (in_array($viewCode, array_column($permissions, 'permission_code'), true)
                            && in_array($code, $selectedCodes, true)) {
                            $view = current(array_filter($permissions, static fn (array $row): bool => $row['permission_code'] === $viewCode));
                            if ($view !== false) {
                                $selected[] = (int) $view['id'];
                            }
                        }
                    }
                }
                $selected = array_values(array_unique($selected));
                $db->table($module['grants'])->where('role_id', $roleID)->delete();
                foreach ($selected as $permissionID) {
                    $grant = ['role_id' => $roleID, 'permission_id' => $permissionID];
                    if ($db->fieldExists('created_at', $module['grants'])) {
                        $grant['created_at'] = gmdate('Y-m-d H:i:s');
                    }
                    $db->table($module['grants'])->insert($grant);
                }
            }
            if (! $db->transStatus()) {
                throw new \RuntimeException('Role permissions could not be saved.');
            }
            $scopes = $this->request->getPost('role_scopes');
            if (is_array($scopes)) {
                foreach ($scopes as $modKey => $scopeConfig) {
                    if (is_array($scopeConfig)) {
                        $this->ApplicationModel->saveRoleScope(
                            $roleID,
                            (string) $modKey,
                            (string) ($scopeConfig['scope_type'] ?? 'department'),
                            (array) ($scopeConfig['department_ids'] ?? [])
                        );
                    }
                }
            }
            $db->transCommit();
            session()->setFlashdata('notif_success', 'Module permissions saved for ' . $role['role_name'] . '.');
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Unable to save centralized module permissions: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('notif_error', 'Module permissions could not be saved.');
        }
        return redirect()->to(base_url('users/role-access?role=' . $roleID) . '#module-permissions');
    }

    public function updateUser()
    {
        $userID = (int) $this->request->getPost('userID');
        $newPassword = $this->request->getPost('inputPassword');
        if ($newPassword !== null && (! is_string($newPassword) || strlen($newPassword) > 72)) {
            session()->setFlashdata('notif_error', 'Password must be at most 72 bytes.');
            return redirect()->to(base_url('users'))->withInput();
        }
        if (! $this->validate([
            'userID'         => 'required|is_natural_no_zero|is_not_unique[users.id]',
            'inputFullname'  => 'required|max_length[255]',
            'inputEmpNumber' => 'permit_empty|max_length[50]',
            'inputUsername'  => 'required|valid_email|max_length[255]|is_unique[users.username,id,' . $userID . ']',
            'inputPassword'  => 'permit_empty|min_length[12]|max_length[72]',
            'inputOffice'    => 'required|is_natural_no_zero|is_not_unique[offices.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $empNumber = trim((string) $this->request->getPost('inputEmpNumber'));
        if (! $this->validateUserEmployeeNumber($empNumber)) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $roleIds = $this->validateSelectedRoles();
        if ($roleIds === null) {
            session()->setFlashdata('notif_error', 'Choose at least one valid role.');
            return redirect()->to(base_url('users'))->withInput();
        }
        $office = $this->ApplicationModel->getOffice((int) $this->request->getPost('inputOffice'));
        if ($office === null || $office['status'] !== 'active') {
            session()->setFlashdata('notif_error', 'Choose an active office for this account.');
            return redirect()->to(base_url('users'))->withInput();
        }
        $postData = $this->request->getPost(null);
        $postData['inputEmpNumber'] = $empNumber;
        $postData['inputRoles'] = $roleIds;
        $postData['inputRole'] = $roleIds[0];
        $updateUser = $this->ApplicationModel->updateUser($postData);
        if ($updateUser) {
            session()->setFlashdata('notif_success', '<b>Successfully update user data</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update user data</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function deleteUser($userID)
    {
        if (! ctype_digit((string) $userID) || (int) $userID === (int) session()->get('userID')) {
            return redirect()->to(base_url('users'));
        }
        $deleteUser = $this->ApplicationModel->deleteUser($userID);
        if ($deleteUser) {
            session()->setFlashdata('notif_success', '<b>Successfully delete user</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to delete user</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function roleAccess()
    {
        $roleValue    = $this->request->getGet('role');
        if (! is_string($roleValue) || ! ctype_digit($roleValue) || (int) $roleValue < 1) {
            return redirect()->to(base_url('users'));
        }
        $role         = (int) $roleValue;
        $userRole     = $this->ApplicationModel->getUserRole($role);
        if (!$userRole) {
            return redirect()->to(base_url('users'));
        }
        $data = array_merge($this->data, [
            'title'             => 'Role Access',
            'MenuCategories'    => $this->ApplicationModel->getMenuCategory(),
            'Menus'             => $this->ApplicationModel->getMenu(),
            'Submenus'          => $this->ApplicationModel->getSubmenu(),
            'UserAccess'        => $this->ApplicationModel->getAccessMenu($role),
            'AccessMap'         => $this->ApplicationModel->getRoleAccessMap((int) $role),
            'ModulePermissionCatalog' => $this->modulePermissionCatalog((int) $role),
            'RoleScopes'        => $this->ApplicationModel->getRoleScopes((int) $role),
            'Offices'           => $this->ApplicationModel->getOffices(true),
            'role'              => $this->ApplicationModel->getUserRole($role)
        ]);
        return view('pages/settings/role_access', $data);
    }

    public function changeMenuCategoryPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'menuCategoryID' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserMenuCategoryAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteMenuCategoryPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertMenuCategoryPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function changeMenuPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'menuID' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteMenuPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertMenuPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function changeSubMenuPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'submenuID' => 'required|is_natural_no_zero|is_not_unique[user_submenu.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserSubmenuAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteSubmenuPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertSubmenuPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function menuManagement()
    {
        $data = array_merge($this->data, [
            'title'             => 'Menu Management',
            'MenuCategories'    => $this->ApplicationModel->getMenuCategory(),
            'Menus'             => $this->ApplicationModel->getMenu(),
            'Submenus'          => $this->ApplicationModel->getSubmenu(),
            'validation'        => $this->validation
        ]);
        return view('pages/settings/menu_management', $data);
    }

    public function createMenuCategory()
    {
        if (! $this->validate([
            'inputMenuCategory' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu_category.menu_category]',
                'errors'    => [
                    'required'  => 'Menu Category must be required.',
                    'is_unique' => 'Menu Category cannot be same.'
                ]
            ]
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $createMenuCategory = $this->ApplicationModel->createMenuCategory($this->request->getPost(null));
        if ($createMenuCategory) {
            session()->setFlashdata('notif_success', '<b>Successfully create menu category</b>');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create menu category</b>');
            return redirect()->to(base_url('menu-management'));
        }
    }
    public function updateMenuCategory()
    {
        $categoryID = (int) $this->request->getPost('menuCategoryID');
        if (! $this->validate([
            'menuCategoryID' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
            'inputMenuCategory' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu_category.menu_category,id,' . $categoryID . ']',
                'errors'    => [
                    'required'  => 'Menu Category must be required.',
                    'is_unique' => 'Menu Category cannot be same'
                ]
            ]
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $updateMenuCategory = $this->ApplicationModel->updateMenuCategory($this->request->getPost(null));
        if ($updateMenuCategory) {
            session()->setFlashdata('notif_success', '<b>Successfully update Menu Category </b> ');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update Menu Category </b> ');
            return redirect()->to(base_url('menu-management'));
        }
    }

    public function reorderMenuCategories()
    {
        $rawIds = $this->request->getPost('category_ids');
        if (! is_array($rawIds)) {
            $json = $this->request->getJSON(true);
            $rawIds = is_array($json['category_ids'] ?? null) ? $json['category_ids'] : [];
        }

        $categoryIds = [];
        foreach ($rawIds as $rawId) {
            $id = (int) $rawId;
            if ($id <= 0 || in_array($id, $categoryIds, true)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok'        => false,
                    'message'   => 'Invalid category order payload.',
                    'csrfName'  => csrf_token(),
                    'csrfToken' => csrf_hash(),
                ]);
            }
            $categoryIds[] = $id;
        }

        if ($categoryIds === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => 'No categories were provided for reordering.',
                'csrfName'  => csrf_token(),
                'csrfToken' => csrf_hash(),
            ]);
        }

        if (! $this->ApplicationModel->reorderMenuCategories($categoryIds)) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'message'   => 'Unable to save navigation order. Ensure database migrations are up to date.',
                'csrfName'  => csrf_token(),
                'csrfToken' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'ok'          => true,
            'message'     => 'Navigation order saved and applied to sidebar.',
            'categoryIds' => $categoryIds,
            'csrfName'    => csrf_token(),
            'csrfToken'   => csrf_hash(),
        ]);
    }

    public function updateMenu()
    {
        $menuID = (int) $this->request->getPost('menuID');
        if (!$this->validate([
            'menuID' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
            'inputMenuCategory2' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
            'inputMenuTitle' => 'required|max_length[255]|is_unique[user_menu.title,id,' . $menuID . ']',
            'inputMenuIcon' => 'required|alpha_dash|max_length[50]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->updateMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', '<b>Successfully updated menu</b>');
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update menu</b>');
        }
        return redirect()->to(base_url('menu-management'));
    }

    public function createMenu()
    {
        if (!$this->validate([
            'inputMenuCategory2' => [
                'rules'     => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
                'errors'    => [
                    'required'  => 'Menu Category must be required.'
                ]
            ],
            'inputMenuTitle' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu.title]',
                'errors'    => [
                    'required'  => 'Menu Title must be required.',
                    'is_unique' => 'Menu Title cannot be same'
                ]
            ],
            'inputMenuURL' => [
                'rules'     => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_menu.url]',
                'errors'    => [
                    'required'  => 'Menu Url must be required.',
                    'is_unique' => 'Menu Url cannot be same'
                ]
            ],
            'inputMenuIcon' => [
                'rules'     => 'required|alpha_dash|max_length[50]',
                'errors'    => [
                    'required'  => 'Menu Icon must be required.'
                ]
            ]
        ])) {
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->createMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', 'Menu created successfully.');
        } else {
            session()->setFlashdata('notif_error', 'Unable to create menu.');
        }

        return redirect()->to(base_url('menu-management'));
    }

    public function createSubMenu()
    {
        if (!$this->validate([
            'inputMenu' => [
                'rules'     => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
                'errors'    => [
                    'required'  => 'Menu must be required.'
                ]
            ],
            'inputSubmenuTitle' => [
                'rules'     => 'required|max_length[255]|is_unique[user_submenu.title]',
                'errors'    => [
                    'required'  => 'Submenu Title must be required.',
                    'is_unique' => 'Submenu Title cannot be same'
                ]
            ],
            'inputSubmenuURL' => [
                'rules'     => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_submenu.url]',
                'errors'    => [
                    'required'  => 'Submenu Url must be required.',
                    'is_unique' => 'Submenu Url cannot be same'
                ]
            ],
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $createSubMenu = $this->ApplicationModel->createSubMenu($this->request->getPost(null));
        if ($createSubMenu) {
            session()->setFlashdata('notif_success', '<b>Successfully create submenu </b> ');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create submenu </b> ');
            return redirect()->to(base_url('menu-management'));
        }
    }

    public function updateSubMenu()
    {
        $submenuID = (int) $this->request->getPost('submenuID');
        if (!$this->validate([
            'submenuID' => 'required|is_natural_no_zero|is_not_unique[user_submenu.id]',
            'inputMenu' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
            'inputSubmenuTitle' => 'required|max_length[255]|is_unique[user_submenu.title,id,' . $submenuID . ']',
            'inputSubmenuURL' => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_submenu.url,id,' . $submenuID . ']',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->updateSubMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', '<b>Successfully updated submenu</b>');
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update submenu</b>');
        }
        return redirect()->to(base_url('menu-management'));
    }

    public function saveUiTheme()
    {
        $service = new \App\Services\UiThemeService();
        $current = $this->ApplicationModel->getSystemPreferences();
        $presets = $service->getBuiltInPresets();
        $customTemplates = $service->parseCustomTemplates($current['ui_custom_templates_json'] ?? null);

        $presetKey = trim((string) $this->request->getPost('ui_theme_preset'));
        if (! isset($presets[$presetKey]) && ! isset($customTemplates[$presetKey])) {
            $presetKey = 'elgu-default';
        }

        $fallback = $presets[$presetKey]['config']
            ?? $customTemplates[$presetKey]['config']
            ?? $presets['elgu-default']['config'];

        $post = $this->request->getPost();
        $post['login_grid_overlay'] = ! empty($post['login_grid_overlay']);
        $post['login_glass_card'] = ! empty($post['login_glass_card']);
        $post['allow_user_override'] = ! empty($post['allow_user_override']);

        $sanitized = $service->sanitizeThemeConfig($post, $fallback);

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'ui_theme_preset' => $presetKey,
            'ui_theme_json'   => json_encode($sanitized, JSON_UNESCAPED_SLASHES),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata(
            $updated ? 'notif_success' : 'notif_error',
            $updated ? 'UI theme and customization settings saved.' : 'Could not save UI theme settings.'
        );

        return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
    }

    public function resetUiTheme()
    {
        $service = new \App\Services\UiThemeService();
        $presets = $service->getBuiltInPresets();
        $current = $this->ApplicationModel->getSystemPreferences();
        $customTemplates = $service->parseCustomTemplates($current['ui_custom_templates_json'] ?? null);

        $presetKey = trim((string) $this->request->getPost('ui_theme_preset'));
        if (! isset($presets[$presetKey]) && ! isset($customTemplates[$presetKey])) {
            $presetKey = 'elgu-default';
        }

        $defaultConfig = $presets[$presetKey]['config']
            ?? $customTemplates[$presetKey]['config']
            ?? $presets['elgu-default']['config'];

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'ui_theme_preset' => $presetKey,
            'ui_theme_json'   => json_encode($defaultConfig, JSON_UNESCAPED_SLASHES),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata(
            $updated ? 'notif_success' : 'notif_error',
            $updated ? 'UI theme reset to template defaults.' : 'Could not reset UI theme.'
        );

        return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
    }

    public function saveUiThemeTemplate()
    {
        $name = trim((string) $this->request->getPost('template_name'));
        $description = trim((string) $this->request->getPost('template_description'));

        if ($name === '' || mb_strlen($name) > 60) {
            session()->setFlashdata('notif_error', 'Provide a template name (1–60 characters).');
            return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
        }

        $service = new \App\Services\UiThemeService();
        $slug = $service->slugifyTemplateKey($name);
        if ($slug === '' || isset($service->getBuiltInPresets()[$slug])) {
            session()->setFlashdata('notif_error', 'Choose a unique template name that does not conflict with built-in presets.');
            return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
        }

        $current = $this->ApplicationModel->getSystemPreferences();
        $customTemplates = $service->parseCustomTemplates($current['ui_custom_templates_json'] ?? null);

        $rawConfig = $this->request->getPost('template_config_json');
        $decodedConfig = is_string($rawConfig) && trim($rawConfig) !== '' ? json_decode($rawConfig, true) : null;
        $resolved = $service->resolveFromPreferences($current);
        $config = is_array($decodedConfig)
            ? $service->sanitizeThemeConfig($decodedConfig, $resolved['config'])
            : $resolved['config'];

        $customTemplates[$slug] = [
            'key'         => $slug,
            'name'        => $name,
            'description' => $description !== '' ? mb_substr(strip_tags($description), 0, 140) : 'Custom saved theme template.',
            'config'      => $config,
            'is_custom'   => true,
        ];

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'ui_theme_preset'          => $slug,
            'ui_theme_json'            => json_encode($config, JSON_UNESCAPED_SLASHES),
            'ui_custom_templates_json' => json_encode($customTemplates, JSON_UNESCAPED_SLASHES),
            'updated_at'               => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata(
            $updated ? 'notif_success' : 'notif_error',
            $updated ? 'Custom theme template "' . $name . '" saved and applied.' : 'Could not save custom theme template.'
        );

        return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
    }

    public function deleteUiThemeTemplate()
    {
        $slug = trim((string) $this->request->getPost('template_key'));
        $service = new \App\Services\UiThemeService();
        $current = $this->ApplicationModel->getSystemPreferences();
        $customTemplates = $service->parseCustomTemplates($current['ui_custom_templates_json'] ?? null);

        if (! isset($customTemplates[$slug])) {
            session()->setFlashdata('notif_error', 'Custom template not found.');
            return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
        }

        unset($customTemplates[$slug]);
        $updatePayload = [
            'ui_custom_templates_json' => json_encode($customTemplates, JSON_UNESCAPED_SLASHES),
            'updated_at'               => date('Y-m-d H:i:s'),
        ];

        if (($current['ui_theme_preset'] ?? '') === $slug) {
            $updatePayload['ui_theme_preset'] = 'elgu-default';
            $updatePayload['ui_theme_json'] = null;
        }

        $updated = $this->ApplicationModel->updateSystemPreferences($updatePayload);
        session()->setFlashdata(
            $updated ? 'notif_success' : 'notif_error',
            $updated ? 'Custom theme template deleted.' : 'Could not delete custom theme template.'
        );

        return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
    }

    public function exportUiTheme()
    {
        $service = new \App\Services\UiThemeService();
        $current = $this->ApplicationModel->getSystemPreferences();
        $resolved = $service->resolveFromPreferences($current);
        $json = $service->exportJson($resolved['preset'], $resolved['config']);

        return $this->response
            ->setHeader('Content-Type', 'application/json; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="elgu-ui-theme-' . $resolved['preset'] . '.json"')
            ->setBody($json);
    }

    public function importUiTheme()
    {
        $rawJson = (string) $this->request->getPost('theme_json_payload');
        $file = $this->request->getFile('theme_json_file');
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid() || $file->getSize() > 256 * 1024) {
                session()->setFlashdata('notif_error', 'Theme JSON file must be valid and under 256 KB.');
                return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
            }
            $contents = @file_get_contents($file->getTempName());
            if (is_string($contents)) {
                $rawJson = $contents;
            }
        }

        $service = new \App\Services\UiThemeService();
        $parsed = $service->importJson($rawJson);
        if (! $parsed['ok']) {
            session()->setFlashdata('notif_error', $parsed['error'] ?? 'Invalid theme JSON.');
            return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
        }

        $current = $this->ApplicationModel->getSystemPreferences();
        $presets = $service->getBuiltInPresets();
        $customTemplates = $service->parseCustomTemplates($current['ui_custom_templates_json'] ?? null);
        $presetKey = $parsed['preset'] ?? 'elgu-default';
        if (! isset($presets[$presetKey]) && ! isset($customTemplates[$presetKey])) {
            $presetKey = 'elgu-default';
        }

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'ui_theme_preset' => $presetKey,
            'ui_theme_json'   => json_encode($parsed['config'], JSON_UNESCAPED_SLASHES),
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        session()->setFlashdata(
            $updated ? 'notif_success' : 'notif_error',
            $updated ? 'Theme JSON imported and applied.' : 'Could not apply imported theme.'
        );

        return redirect()->to(base_url('system-preferences') . '#ui-theme-panel');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadTtsStudioVoices(): array
    {
        try {
            if (! class_exists(\App\Models\Tts\TtsVoicePresetModel::class) || ! db_connect()->tableExists('tts_voice_presets')) {
                return [];
            }
            $userId = (int) (session()->get('userID') ?? 0);
            return (new \App\Models\Tts\TtsVoicePresetModel())->getAccessibleForUser($userId);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadTtsStudioGenerations(): array
    {
        try {
            if (! class_exists(\App\Models\Tts\TtsGenerationModel::class) || ! db_connect()->tableExists('tts_generations')) {
                return [];
            }
            return (new \App\Models\Tts\TtsGenerationModel())
                ->where('status', 'completed')
                ->orderBy('id', 'DESC')
                ->findAll(30);
        } catch (\Throwable) {
            return [];
        }
    }

}
