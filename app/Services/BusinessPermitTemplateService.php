<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;

class BusinessPermitTemplateService
{
    public const TYPES = ['notice', 'issuance'];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public static function tokenCatalog(): array
    {
        return [
            'Establishment' => [
                'business_name' => 'Business Name',
                'trade_name' => 'Trade Name',
                'business_identification_number' => 'Business Identification Number (BIN)',
                'permit_no' => 'Permit No.',
                'business_address' => 'Business Address',
                'business_barangay' => 'Barangay (Business Address)',
                'type_of_business' => 'Type of Business',
                'nature_of_business' => 'Nature of Business',
                'business_area' => 'Business Area',
                'floor_area' => 'Floor Area',
                'plate_no' => 'Plate No.',
            ],
            'Owner / Taxpayer' => [
                'owner_full_name' => 'Owner Full Name',
                'last_name' => 'Last Name',
                'first_name' => 'First Name',
                'middle_name' => 'Middle Name',
                'extension_name' => 'Extension Name',
                'sex' => 'Sex',
                'tin' => 'TIN',
                'registration_no' => 'Registration No.',
                'owner_address' => 'Address of the Owner',
                'contact_number' => 'Contact Number',
                'email_address' => 'Email Address',
            ],
            'Permit & Application' => [
                'application_date' => 'Application Date',
                'application_type' => 'Type of Application',
                'application_method' => 'Application Method',
                'tax_year' => 'Tax Year',
                'date_issued' => 'Date Issued',
                'valid_until' => 'Valid Until',
            ],
            'Financial & Payment' => [
                'capital_investment' => 'Capital Investment',
                'capital_investment_breakdown' => 'Capital Investment Breakdown',
                'gross_sales' => 'Gross Sales',
                'gross_sales_essential' => 'Gross Sales Essential',
                'gross_sales_non_essential' => 'Gross Sales Non-Essential',
                'mode_of_payment' => 'Mode of Payment',
                'online_payment' => 'Online Payment',
                'total_amount_paid' => 'Total Amount Paid',
                'or_number' => 'O.R. Number',
                'or_date' => 'O.R. Date',
                'or_date_2' => 'O.R. Date 2',
                'or_date_3' => 'O.R. Date 3',
                'or_date_4' => 'O.R. Date 4',
                'surcharge' => 'Surcharge',
                'interest' => 'Interest',
                'male_employees' => 'No. of Male Employees',
                'female_employees' => 'No. of Female Employees',
                'employee_count' => 'Total Employees',
                'remarks' => 'Remarks',
            ],
            'Notice / Issuance Record' => [
                'issuance_type' => 'Issuance Type',
                'record_title' => 'Record Title',
                'record_status' => 'Record Status',
                'reference_no' => 'Reference Number',
                'recipient' => 'Recipient',
                'start_date' => 'Start / Issue Date',
                'due_date' => 'Due Date',
                'closed_date' => 'Closed / Served Date',
                'notes' => 'Findings and Notes',
            ],
            'System / LGU' => [
                'system_name' => 'LGU / System Name',
                'current_date' => 'Current Date',
                'current_year' => 'Current Year',
            ],
        ];
    }

    public static function allowedTokens(): array
    {
        $tokens = [];
        foreach (self::tokenCatalog() as $group) {
            foreach (array_keys($group) as $token) {
                $tokens[] = $token;
            }
        }
        return array_values(array_unique($tokens));
    }

    public static function starterTemplates(): array
    {
        return [
            [
                'template_type' => 'notice',
                'template_name' => 'Standard Business Notice',
                'description' => 'Default official notice template for business establishments.',
                'content_html' => '<div class="bp-doc-header"><p class="bp-doc-eyebrow">Republic of the Philippines</p><h1>{{system_name}}</h1><p class="bp-doc-office">Business Permits and Licensing Office</p></div>'
                    . '<h2 class="bp-doc-title">{{record_title}}</h2>'
                    . '<table class="bp-doc-meta"><tbody>'
                    . '<tr><th>Reference No.</th><td>{{reference_no}}</td><th>Date Issued</th><td>{{start_date}}</td></tr>'
                    . '<tr><th>Business Name</th><td>{{business_name}}</td><th>BIN</th><td>{{business_identification_number}}</td></tr>'
                    . '<tr><th>Owner / Recipient</th><td>{{owner_full_name}} ({{recipient}})</td><th>Due Date</th><td>{{due_date}}</td></tr>'
                    . '<tr><th>Business Address</th><td colspan="3">{{business_address}}</td></tr>'
                    . '</tbody></table>'
                    . '<div class="bp-doc-body"><p>Dear <strong>{{recipient}}</strong>,</p>'
                    . '<p>This official notice is issued to <strong>{{business_name}}</strong> (BIN: <strong>{{business_identification_number}}</strong>, Permit No.: <strong>{{permit_no}}</strong>) located at {{business_address}}.</p>'
                    . '<p><strong>Details / Findings:</strong></p><p>{{notes}}</p>'
                    . '<p>Please comply with or respond to this notice on or before <strong>{{due_date}}</strong>.</p></div>'
                    . '<div class="bp-doc-signatures"><div><p class="bp-sig-line">Prepared by</p><p class="bp-sig-role">BPLO Officer</p></div><div><p class="bp-sig-line">Received by</p><p class="bp-sig-role">{{recipient}}</p></div></div>',
                'content_css' => 'body{font-family:Arial,Helvetica,sans-serif;color:#1f2937;font-size:12pt;line-height:1.5;margin:24px;}'
                    . '.bp-doc-header{text-align:center;border-bottom:2px solid #1e3a5f;padding-bottom:12px;margin-bottom:18px;}'
                    . '.bp-doc-eyebrow{margin:0;font-size:10pt;text-transform:uppercase;letter-spacing:0.06em;color:#4b5563;}'
                    . '.bp-doc-header h1{margin:4px 0;font-size:16pt;color:#1e3a5f;}'
                    . '.bp-doc-office{margin:0;font-size:11pt;font-weight:bold;color:#374151;}'
                    . '.bp-doc-title{text-align:center;font-size:14pt;text-transform:uppercase;margin:16px 0;}'
                    . '.bp-doc-meta{width:100%;border-collapse:collapse;margin-bottom:18px;font-size:10.5pt;}'
                    . '.bp-doc-meta th,.bp-doc-meta td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left;}'
                    . '.bp-doc-meta th{background:#f8fafc;width:18%;color:#334155;}'
                    . '.bp-doc-body{margin:16px 0 32px;}'
                    . '.bp-doc-signatures{display:flex;justify-content:space-between;gap:32px;margin-top:48px;}'
                    . '.bp-doc-signatures > div{width:44%;text-align:center;}'
                    . '.bp-sig-line{border-top:1px solid #1f2937;padding-top:6px;margin:0;font-weight:bold;}'
                    . '.bp-sig-role{margin:2px 0 0;font-size:10pt;color:#4b5563;}'
                    . '@media print{body{margin:0;}}',
            ],
            [
                'template_type' => 'issuance',
                'template_name' => 'Standard Business Permit Issuance',
                'description' => 'Default business permit / certificate issuance template.',
                'content_html' => '<div class="bp-permit-frame">'
                    . '<div class="bp-doc-header"><p class="bp-doc-eyebrow">Republic of the Philippines</p><h1>{{system_name}}</h1><p class="bp-doc-office">Office of the Municipal Mayor · Business Permits and Licensing Office</p></div>'
                    . '<h2 class="bp-permit-banner">{{record_title}}</h2>'
                    . '<p class="bp-permit-intro">Pursuant to existing Municipal Ordinances, permit is hereby granted to:</p>'
                    . '<div class="bp-permit-highlight"><h3>{{business_name}}</h3><p>{{trade_name}}</p></div>'
                    . '<table class="bp-doc-meta"><tbody>'
                    . '<tr><th>Business ID (BIN)</th><td>{{business_identification_number}}</td><th>Permit No.</th><td>{{permit_no}}</td></tr>'
                    . '<tr><th>Owner / Taxpayer</th><td>{{owner_full_name}}</td><th>Tax Year</th><td>{{tax_year}}</td></tr>'
                    . '<tr><th>Business Address</th><td colspan="3">{{business_address}}</td></tr>'
                    . '<tr><th>Nature of Business</th><td colspan="3">{{nature_of_business}}</td></tr>'
                    . '<tr><th>O.R. Number</th><td>{{or_number}}</td><th>Amount Paid</th><td>{{total_amount_paid}}</td></tr>'
                    . '<tr><th>Date Issued</th><td>{{date_issued}}</td><th>Valid Until</th><td>{{valid_until}}</td></tr>'
                    . '</tbody></table>'
                    . '<p class="bp-permit-notes">{{notes}}</p>'
                    . '<div class="bp-doc-signatures"><div><p class="bp-sig-line">BPLO Head</p><p class="bp-sig-role">Recommending Approval</p></div><div><p class="bp-sig-line">Municipal Mayor</p><p class="bp-sig-role">Approved</p></div></div>'
                    . '</div>',
                'content_css' => 'body{font-family:Georgia,"Times New Roman",serif;color:#1f2937;font-size:11.5pt;line-height:1.45;margin:20px;}'
                    . '.bp-permit-frame{border:3px double #1e3a5f;padding:24px;}'
                    . '.bp-doc-header{text-align:center;border-bottom:2px solid #1e3a5f;padding-bottom:10px;margin-bottom:14px;}'
                    . '.bp-doc-eyebrow{margin:0;font-size:9.5pt;text-transform:uppercase;letter-spacing:0.08em;color:#4b5563;font-family:Arial,sans-serif;}'
                    . '.bp-doc-header h1{margin:4px 0;font-size:16pt;color:#1e3a5f;}'
                    . '.bp-doc-office{margin:0;font-size:10.5pt;color:#374151;font-family:Arial,sans-serif;}'
                    . '.bp-permit-banner{text-align:center;font-size:17pt;letter-spacing:0.05em;text-transform:uppercase;color:#1e3a5f;margin:14px 0 8px;}'
                    . '.bp-permit-intro{text-align:center;margin:0 0 10px;}'
                    . '.bp-permit-highlight{text-align:center;background:#f8fafc;border:1px solid #cbd5e1;padding:10px 14px;margin-bottom:16px;}'
                    . '.bp-permit-highlight h3{margin:0;font-size:15pt;text-transform:uppercase;}'
                    . '.bp-permit-highlight p{margin:4px 0 0;color:#475569;font-style:italic;}'
                    . '.bp-doc-meta{width:100%;border-collapse:collapse;margin-bottom:14px;font-family:Arial,sans-serif;font-size:10pt;}'
                    . '.bp-doc-meta th,.bp-doc-meta td{border:1px solid #cbd5e1;padding:6px 8px;text-align:left;}'
                    . '.bp-doc-meta th{background:#f1f5f9;width:20%;color:#334155;}'
                    . '.bp-permit-notes{font-size:10pt;color:#4b5563;margin:10px 0 28px;}'
                    . '.bp-doc-signatures{display:flex;justify-content:space-between;gap:32px;margin-top:42px;font-family:Arial,sans-serif;}'
                    . '.bp-doc-signatures > div{width:42%;text-align:center;}'
                    . '.bp-sig-line{border-top:1px solid #1f2937;padding-top:6px;margin:0;font-weight:bold;}'
                    . '.bp-sig-role{margin:2px 0 0;font-size:9.5pt;color:#4b5563;}'
                    . '@media print{body{margin:0;}}',
            ],
        ];
    }

    public static function sampleTokens(): array
    {
        return [
            'business_name' => 'Paete Woodcraft & Souvenir Shop',
            'trade_name' => 'Paete Heritage Crafts',
            'business_identification_number' => 'BIN-2026-00142',
            'permit_no' => 'BP-2026-0418',
            'business_address' => '124 J. Rizal St., Brgy. Quinale, Paete, Laguna',
            'business_barangay' => 'Quinale',
            'type_of_business' => 'Single Proprietorship',
            'nature_of_business' => 'Woodcarving, Handicrafts & Retail',
            'business_area' => '48.00',
            'floor_area' => '45.00',
            'plate_no' => 'PLT-0418',
            'owner_full_name' => 'Juan M. Dela Cruz',
            'last_name' => 'Dela Cruz',
            'first_name' => 'Juan',
            'middle_name' => 'Mendoza',
            'extension_name' => '',
            'sex' => 'Male',
            'tin' => '123-456-789-000',
            'registration_no' => 'DTI-4029183',
            'owner_address' => '124 J. Rizal St., Brgy. Quinale, Paete, Laguna',
            'contact_number' => '0917-555-0142',
            'email_address' => 'owner@example.test',
            'application_date' => '2026-01-10',
            'application_type' => 'Renewal',
            'application_method' => 'Walk-in',
            'tax_year' => '2026',
            'date_issued' => '2026-01-15',
            'valid_until' => '2026-12-31',
            'capital_investment' => '250000.00',
            'capital_investment_breakdown' => 'Inventory: 150,000; Equipment: 100,000',
            'gross_sales' => '680000.00',
            'gross_sales_essential' => '0.00',
            'gross_sales_non_essential' => '680000.00',
            'mode_of_payment' => 'Annual',
            'online_payment' => 'No',
            'total_amount_paid' => '8450.00',
            'or_number' => 'OR-2026-99104',
            'or_date' => '2026-01-15',
            'or_date_2' => '',
            'or_date_3' => '',
            'or_date_4' => '',
            'surcharge' => '0.00',
            'interest' => '0.00',
            'male_employees' => '3',
            'female_employees' => '2',
            'employee_count' => '5',
            'remarks' => 'Cleared by Fire & Sanitary Inspection.',
            'issuance_type' => 'Certification',
            'record_title' => 'Notice of Inspection / Business Permit',
            'record_status' => 'Issued',
            'reference_no' => 'BPLO-2026-0088',
            'recipient' => 'Juan M. Dela Cruz',
            'start_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime('+15 days')),
            'closed_date' => '',
            'notes' => 'Please ensure your current Mayor\'s Permit and O.R. are displayed prominently.',
            'system_name' => 'Municipal Government of Paete',
            'current_date' => date('Y-m-d'),
            'current_year' => date('Y'),
        ];
    }

    public function ensureDefaults(): void
    {
        if (! $this->db->tableExists('business_templates')) {
            return;
        }
        foreach (self::starterTemplates() as $starter) {
            $exists = $this->db->table('business_templates')
                ->where('template_type', $starter['template_type'])
                ->countAllResults() > 0;
            if ($exists) {
                continue;
            }
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('business_templates')->insert([
                'template_type' => $starter['template_type'],
                'template_name' => $starter['template_name'],
                'description' => $starter['description'],
                'content_html' => $starter['content_html'],
                'content_css' => $starter['content_css'],
                'is_default' => 1,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function templates(?string $type = null, bool $activeOnly = false): array
    {
        $this->ensureDefaults();
        $builder = $this->db->table('business_templates')
            ->orderBy('template_type', 'ASC')
            ->orderBy('is_default', 'DESC')
            ->orderBy('template_name', 'ASC');
        if ($type !== null && in_array($type, self::TYPES, true)) {
            $builder->where('template_type', $type);
        }
        if ($activeOnly) {
            $builder->where('active', 1);
        }
        return $builder->get()->getResultArray();
    }

    public function template(int $id): ?array
    {
        return $this->db->table('business_templates')->where('id', $id)->get()->getRowArray() ?: null;
    }

    public function defaultTemplate(string $type): ?array
    {
        $this->ensureDefaults();
        if (! in_array($type, self::TYPES, true)) {
            return null;
        }
        $row = $this->db->table('business_templates')
            ->where(['template_type' => $type, 'active' => 1])
            ->orderBy('is_default', 'DESC')
            ->orderBy('updated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function save(array $data, int $actor, int $id = 0): int
    {
        $type = trim((string) ($data['template_type'] ?? ''));
        $name = trim((string) ($data['template_name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $html = (string) ($data['content_html'] ?? '');
        $css = (string) ($data['content_css'] ?? '');
        $isDefault = isset($data['is_default']) && (string) $data['is_default'] !== '0' ? 1 : 0;
        $active = $isDefault === 1 ? 1 : (isset($data['active']) && (string) $data['active'] !== '0' ? 1 : 0);

        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Choose Notice or Issuance as the template type.');
        }
        if ($name === '' || mb_strlen($name) > 150) {
            throw new InvalidArgumentException('Enter a template name (up to 150 characters).');
        }
        if (mb_strlen($description) > 255) {
            throw new InvalidArgumentException('Description must be 255 characters or fewer.');
        }
        if (trim(strip_tags($html)) === '' && ! str_contains($html, '{{')) {
            throw new InvalidArgumentException('Template HTML content cannot be empty.');
        }
        if (mb_strlen($html) > 100000 || mb_strlen($css) > 40000) {
            throw new InvalidArgumentException('Template HTML or CSS exceeds the maximum allowed size.');
        }

        $this->validateContent($html, $css);

        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'template_type' => $type,
            'template_name' => $name,
            'description' => $description !== '' ? $description : null,
            'content_html' => $html,
            'content_css' => $css,
            'is_default' => $isDefault,
            'active' => $active,
            'updated_by' => $actor > 0 ? $actor : null,
            'updated_at' => $now,
        ];

        if ($id > 0) {
            if ($this->template($id) === null) {
                throw new DomainException('Template not found.');
            }
            $this->db->table('business_templates')->where('id', $id)->update($row);
            $savedId = $id;
        } else {
            $row['created_by'] = $actor > 0 ? $actor : null;
            $row['created_at'] = $now;
            $this->db->table('business_templates')->insert($row);
            $savedId = (int) $this->db->insertID();
        }

        if ($isDefault === 1) {
            $this->db->table('business_templates')
                ->where('template_type', $type)
                ->where('id !=', $savedId)
                ->update(['is_default' => 0]);
        }

        return $savedId;
    }

    public function delete(int $id): void
    {
        $template = $this->template($id);
        if ($template === null) {
            throw new DomainException('Template not found.');
        }
        $type = (string) $template['template_type'];
        $this->db->table('business_templates')->where('id', $id)->delete();

        $remaining = $this->db->table('business_templates')->where('template_type', $type)->countAllResults();
        if ($remaining === 0) {
            $this->ensureDefaults();
        } elseif ((int) $template['is_default'] === 1) {
            $fallback = $this->db->table('business_templates')
                ->where('template_type', $type)
                ->orderBy('active', 'DESC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            if ($fallback !== null) {
                $this->db->table('business_templates')
                    ->where('id', (int) $fallback['id'])
                    ->update(['is_default' => 1, 'active' => 1]);
            }
        }
    }

    public function validateContent(string $html, string $css): void
    {
        if (
            preg_match('/<\s*(script|iframe|object|embed|form|svg|style|link|meta|base)\b|\son[a-z]+\s*=|javascript\s*:/i', $html . $css)
            || preg_match('/@import|url\s*\(|expression\s*\(|behavior\s*:/i', $html . $css)
            || preg_match('/(?:href|src|srcset)\s*=\s*[\'"]\s*(?:https?:|\/\/|data:)/i', $html)
        ) {
            throw new DomainException('Scripts, embedded content, event handlers, external assets, and unsafe URLs are not allowed.');
        }

        preg_match_all('/\{\{\s*([#\/]?)([a-zA-Z0-9_]+)\s*\}\}/', $html . $css, $matches, PREG_SET_ORDER);
        $allowed = self::allowedTokens();
        foreach ($matches as $match) {
            if ($match[1] !== '' || ! in_array($match[2], $allowed, true)) {
                throw new DomainException('Unsupported template token: ' . $match[2]);
            }
        }
    }

    public function resolveTokens(?array $record, ?array $establishment, array $preferences = []): array
    {
        $raw = [];
        if ($establishment !== null) {
            $decoded = $establishment['data'] ?? json_decode((string) ($establishment['raw_data_json'] ?? ''), true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        $tokens = [];
        foreach (BusinessPermitService::FIELDS as $key => $label) {
            $value = $raw[$key] ?? ($establishment[$key] ?? '');
            $tokens[$key] = (string) $value;
        }
        if ($tokens['business_barangay'] === '' && ! empty($establishment['barangay'])) {
            $tokens['business_barangay'] = (string) $establishment['barangay'];
        }

        $ownerParts = array_filter([
            trim($tokens['first_name'] ?? ''),
            trim($tokens['middle_name'] ?? ''),
            trim($tokens['last_name'] ?? ''),
            trim($tokens['extension_name'] ?? ''),
        ], static fn ($part) => $part !== '');
        $tokens['owner_full_name'] = implode(' ', $ownerParts);

        $rawIssuanceType = trim((string) ($record['issuance_type'] ?? ''));
        $tokens['issuance_type'] = $rawIssuanceType !== ''
            ? (BusinessPermitService::ISSUANCE_TYPES[$rawIssuanceType] ?? ucwords(str_replace('_', ' ', $rawIssuanceType)))
            : '';
        $tokens['record_title'] = (string) ($record['title'] ?? '');
        $tokens['record_status'] = $record !== null ? ucwords(str_replace('_', ' ', (string) ($record['status'] ?? ''))) : '';
        $tokens['reference_no'] = (string) ($record['reference_no'] ?? '');
        $tokens['recipient'] = (string) ($record['recipient'] ?? '') ?: $tokens['owner_full_name'];
        $tokens['start_date'] = (string) ($record['start_date'] ?? '');
        $tokens['due_date'] = (string) ($record['due_date'] ?? '');
        $tokens['closed_date'] = (string) ($record['closed_date'] ?? '');
        $tokens['notes'] = (string) ($record['notes'] ?? '');

        $tokens['system_name'] = (string) ($preferences['application_name'] ?? 'Municipal Government of Paete');
        $tokens['current_date'] = date('Y-m-d');
        $tokens['current_year'] = date('Y');

        return $tokens;
    }

    public function render(int $templateId, ?array $record = null, ?array $establishment = null, array $preferences = []): array
    {
        $template = $this->template($templateId);
        if ($template === null) {
            throw new DomainException('Template not found.');
        }

        $tokens = $this->resolveTokens($record, $establishment, $preferences);
        $html = (string) $template['content_html'];
        $css = (string) ($template['content_css'] ?? '');

        foreach ($tokens as $key => $value) {
            $html = preg_replace('/\{\{\s*' . preg_quote($key, '/') . '\s*\}\}/', esc($value), $html) ?? $html;
        }

        return [
            'template' => $template,
            'html' => $html,
            'css' => $css,
            'tokens' => $tokens,
        ];
    }
}
