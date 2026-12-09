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
                'province_name' => 'Province Name',
                'lgu_type' => 'LGU Type (Municipality / City)',
                'lgu_name' => 'LGU Name',
                'mayor_title' => 'Mayor Title',
                'lgu_address' => 'LGU Address',
                'bplo_email' => 'BPLO Email',
                'bplo_contact' => 'BPLO Contact',
                'lgu_seal_url' => 'LGU Seal URL',
                'bplo_or_bagong_pilipinas_logo_url' => 'Secondary Logo URL',
                'lead_inspector_name' => 'Lead Inspector Name',
                'bplo_head_name' => 'BPLO Head Name',
                'mayor_full_name' => 'Mayor Full Name',
                'legal_officer_name' => 'Legal Officer Name',
            ],
            'Compliance & Post-Audit' => [
                'notice_control_no' => 'Notice Control No.',
                'notice_title' => 'Notice Title',
                'notice_subtitle' => 'Notice Subtitle',
                'inspection_order_no' => 'Inspection Order No.',
                'inspection_date' => 'Inspection Date',
                'reinspection_date' => 'Re-Inspection Date',
                'owner_last_name' => 'Owner Last Name',
                'business_trade_name' => 'Business / Trade Name',
                'business_full_address' => 'Business Full Address',
                'barangay_name' => 'Barangay Name',
                'cure_period_days' => 'Cure Period (Days)',
                'compliance_deadline_date' => 'Compliance Deadline Date',
                'previous_notice_reference' => 'Previous Notice Reference',
                'ntc_control_no' => 'NTC Control No.',
                'ntc_issue_date' => 'NTC Issue Date',
                'nov_control_no' => 'NOV Control No.',
                'nov_issue_date' => 'NOV Issue Date',
                'sco_control_no' => 'SCO Control No.',
                'sco_issue_date' => 'SCO Issue Date',
                'total_fine_amount' => 'Total Administrative Fine',
                'grace_period_days' => 'Grace Period (Days)',
                'nov_deadline_date' => 'NOV Deadline Date',
                'top_number' => 'Order of Payment (TOP) No.',
                'hearing_date' => 'Hearing Date',
                'hearing_time' => 'Hearing Time',
                'hearing_venue' => 'Hearing Venue',
                'revoked_or_suspended' => 'Permit Action (Suspended / Revoked)',
                'violated_ordinances_summary' => 'Violated Ordinances Summary',
                'unresolved_violations_list' => 'Unresolved Violations List',
                'clearance_control_no' => 'Clearance Control No.',
                'cited_notices_list' => 'Cited Notices List',
                'clearing_offices_list' => 'Clearing Offices List',
                'lifting_order_control_no' => 'Lifting Order Control No.',
                'closure_execution_date' => 'Closure Execution Date',
                'closure_order_control_no' => 'Closure Order Control No.',
                'summary_of_resolved_violations' => 'Summary of Resolved Violations',
                'compliance_submission_date' => 'Compliance Submission Date',
                'total_paid_amount' => 'Total Paid Amount',
                'qr_verification_url' => 'QR Verification URL',
                'qr_code_data_uri' => 'QR Code Data URI',
                'deficiencies_table' => 'Deficiencies HTML Table',
                'violations_table' => 'Violations HTML Table',
            ],
        ];
    }

    public static function collectionTokens(): array
    {
        return [
            'deficiencies' => ['item_no', 'inspecting_office', 'finding_description', 'ordinance_reference'],
            'violations' => ['item_no', 'violation_description', 'ordinance_reference', 'fine_amount'],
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

    public static function complianceCss(): string
    {
        return '@page{size:A4 portrait;margin:18mm 18mm 20mm 18mm;}'
            . '*{box-sizing:border-box;-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important;}'
            . 'body{font-family:"Times New Roman",Times,Georgia,serif;font-size:11pt;line-height:1.45;color:#111111;background:#ffffff;margin:0;padding:0;}'
            . '.document-sheet{width:100%;max-width:210mm;margin:0 auto;padding:12mm 14mm;background:#ffffff;}'
            . '.lgu-header{display:table;width:100%;border-bottom:2px solid #111111;padding-bottom:10px;margin-bottom:14px;}'
            . '.header-logo-cell{display:table-cell;width:75px;vertical-align:middle;text-align:center;}'
            . '.header-logo-cell img{width:64px;height:64px;object-fit:contain;}'
            . '.header-text-cell{display:table-cell;vertical-align:middle;text-align:center;padding:0 8px;}'
            . '.header-text-cell p{margin:0;line-height:1.25;}'
            . '.gov-line{font-size:10pt;text-transform:uppercase;}'
            . '.lgu-name{font-size:12pt;font-weight:bold;text-transform:uppercase;}'
            . '.office-name{font-size:11pt;font-weight:bold;text-transform:uppercase;margin-top:2px;}'
            . '.contact-line{font-family:Arial,Helvetica,sans-serif;font-size:8pt;color:#444444;margin-top:3px;}'
            . '.meta-grid{width:100%;border-collapse:collapse;margin-bottom:14px;font-family:Arial,Helvetica,sans-serif;font-size:9pt;}'
            . '.meta-grid td{padding:3px 6px;vertical-align:top;}'
            . '.meta-label{font-weight:bold;width:20%;color:#333333;}'
            . '.meta-value{width:30%;}'
            . '.notice-title-block{text-align:center;margin:14px 0 16px 0;}'
            . '.notice-title{font-size:14pt;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;text-decoration:underline;margin:0;}'
            . '.notice-subtitle{font-size:10pt;font-style:italic;margin:3px 0 0 0;}'
            . '.recipient-table{width:100%;border-collapse:collapse;margin-bottom:14px;}'
            . '.recipient-table td{padding:2px 0;vertical-align:top;}'
            . '.recipient-label{width:110px;font-weight:bold;}'
            . '.body-text{text-align:justify;margin:0 0 11px 0;}'
            . '.findings-table{width:100%;border-collapse:collapse;margin:12px 0 14px 0;font-size:9.5pt;page-break-inside:auto;}'
            . '.findings-table thead{display:table-header-group;}'
            . '.findings-table tr{page-break-inside:avoid;break-inside:avoid;}'
            . '.findings-table th{background-color:#f3f4f6;border:1px solid #222222;padding:6px 8px;text-align:left;font-family:Arial,Helvetica,sans-serif;font-size:8.5pt;text-transform:uppercase;}'
            . '.findings-table td{border:1px solid #222222;padding:6px 8px;vertical-align:top;}'
            . '.text-center{text-align:center;}.text-right{text-align:right;}'
            . '.signature-section{margin-top:24px;page-break-inside:avoid;break-inside:avoid;}'
            . '.signature-table{width:100%;border-collapse:collapse;}'
            . '.signature-cell{width:46%;vertical-align:top;text-align:center;}'
            . '.signature-spacer{width:8%;}'
            . '.sig-role-label{font-size:9.5pt;margin-bottom:34px;text-align:left;}'
            . '.sig-line{border-top:1px solid #111111;padding-top:4px;font-weight:bold;text-transform:uppercase;font-size:10pt;}'
            . '.sig-title{font-size:9pt;color:#333333;}'
            . '.service-box{margin-top:22px;border-top:1px dashed #444444;padding-top:10px;font-family:Arial,Helvetica,sans-serif;font-size:8.5pt;page-break-inside:avoid;break-inside:avoid;}'
            . '.service-box-title{font-weight:bold;text-transform:uppercase;margin-bottom:8px;}'
            . '.service-grid{width:100%;border-collapse:collapse;}'
            . '.service-grid td{padding:5px 8px 5px 0;width:50%;}'
            . '.fill-blank{display:inline-block;border-bottom:1px solid #222222;min-width:150px;}'
            . '.doc-footer{margin-top:16px;padding-top:8px;border-top:1px solid #cccccc;display:table;width:100%;font-family:Arial,Helvetica,sans-serif;font-size:7.5pt;color:#555555;page-break-inside:avoid;}'
            . '.qr-cell{display:table-cell;width:58px;vertical-align:middle;}'
            . '.qr-cell img{width:52px;height:52px;}'
            . '.footer-note-cell{display:table-cell;vertical-align:middle;padding-left:8px;}';
    }

    private static function lguComplianceShell(string $title, string $subtitle, string $bodyHtml, string $leftRole, string $leftName, string $leftTitle, string $rightRole, string $rightName, string $rightTitle, string $serviceTitle = 'ACKNOWLEDGMENT RECEIPT (For Field / Personal Service)', string $serviceRows = ''): string
    {
        $serviceBlock = $serviceRows !== '' ? '<div class="service-box"><div class="service-box-title">' . $serviceTitle . '</div><table class="service-grid">' . $serviceRows . '</table></div>' : '';
        return '<div class="document-sheet">'
            . '<div class="lgu-header">'
            . '<div class="header-logo-cell"><img src="{{lgu_seal_url}}" alt="LGU Seal"></div>'
            . '<div class="header-text-cell"><p class="gov-line">Republic of the Philippines</p><p class="gov-line">Province of {{province_name}}</p><p class="lgu-name">{{lgu_type}} of {{lgu_name}}</p><p class="office-name">Office of the {{mayor_title}} / Business Permit and Licensing Office (BPLO)</p><p class="contact-line">{{lgu_address}} | {{bplo_email}} | {{bplo_contact}}</p></div>'
            . '<div class="header-logo-cell"><img src="{{bplo_or_bagong_pilipinas_logo_url}}" alt="Secondary Logo"></div>'
            . '</div>'
            . '<table class="meta-grid"><tr><td class="meta-label">Control No.:</td><td class="meta-value"><strong>{{notice_control_no}}</strong></td><td class="meta-label">Date Issued:</td><td class="meta-value">{{date_issued}}</td></tr><tr><td class="meta-label">Business Permit No.:</td><td class="meta-value">{{permit_no}}</td><td class="meta-label">Inspection Order:</td><td class="meta-value">{{inspection_order_no}}</td></tr></table>'
            . '<div class="notice-title-block"><h1 class="notice-title">' . $title . '</h1><p class="notice-subtitle">' . $subtitle . '</p></div>'
            . '<table class="recipient-table"><tr><td class="recipient-label">TO:</td><td><strong>{{owner_full_name}}</strong><br>Owner / Authorized Representative</td></tr><tr><td class="recipient-label">BUSINESS:</td><td><strong>{{business_trade_name}}</strong></td></tr><tr><td class="recipient-label">ADDRESS:</td><td>{{business_full_address}}</td></tr></table>'
            . $bodyHtml
            . '<div class="signature-section"><table class="signature-table"><tr>'
            . '<td class="signature-cell"><div class="sig-role-label">' . $leftRole . '</div><div class="sig-line">' . $leftName . '</div><div class="sig-title">' . $leftTitle . '</div></td>'
            . '<td class="signature-spacer"></td>'
            . '<td class="signature-cell"><div class="sig-role-label">' . $rightRole . '</div><div class="sig-line">' . $rightName . '</div><div class="sig-title">' . $rightTitle . '</div></td>'
            . '</tr></table></div>'
            . $serviceBlock
            . '<div class="doc-footer"><div class="qr-cell"><img src="{{qr_code_data_uri}}" alt="QR Verification"></div><div class="footer-note-cell">System-Generated Official Issuance &bull; Control No.: <strong>{{notice_control_no}}</strong><br>Verify authenticity and live compliance status at: {{qr_verification_url}}</div></div>'
            . '</div>';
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
            [
                'template_type' => 'notice',
                'template_name' => 'Inspection Findings Report',
                'description' => 'Official baseline report logged after every completed JIT post-issuance visit.',
                'content_html' => self::lguComplianceShell(
                    'INSPECTION FINDINGS REPORT',
                    '(Post-Issuance Joint Inspection Team Visit)',
                    '<p class="body-text">Dear Mr./Ms. {{owner_last_name}}:</p>'
                    . '<p class="body-text">Pursuant to Republic Act No. 11032 and JMC No. 01, s. 2021, the Joint Inspection Team (JIT) conducted a post-issuance compliance inspection of <strong>{{business_trade_name}}</strong> on <strong>{{inspection_date}}</strong> under Inspection Order No. <strong>{{inspection_order_no}}</strong>.</p>'
                    . '{{deficiencies_table}}'
                    . '<p class="body-text">This report logs the baseline compliance assessment of participating regulatory offices. Any noted deficiencies shall be subject to the corresponding Notice and cure period directives.</p>',
                    'Lead Inspector:', '{{lead_inspector_name}}', 'Lead Inspector / BPLO Officer',
                    'Noted by:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'ACKNOWLEDGMENT RECEIPT',
                    '<tr><td>Received by: <span class="fill-blank"></span></td><td>Signature: <span class="fill-blank"></span></td></tr><tr><td>Position / Relation: <span class="fill-blank"></span></td><td>Date &amp; Time: <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'notice',
                'template_name' => 'Notice to Comply (NTC)',
                'description' => '1st Notice for minor documentary, sanitary, or structural deficiencies (15-30 days cure period).',
                'content_html' => self::lguComplianceShell(
                    'NOTICE TO COMPLY',
                    '(First Notice)',
                    '<p class="body-text">Dear Mr./Ms. {{owner_last_name}}:</p>'
                    . '<p class="body-text">Pursuant to Republic Act No. 11032 (Ease of Doing Business and Efficient Government Service Delivery Act of 2018) and the Revenue Code of {{lgu_name}}, the Joint Inspection Team (JIT) conducted a post-issuance compliance inspection of your establishment on <strong>{{inspection_date}}</strong> under Inspection Order No. <strong>{{inspection_order_no}}</strong>.</p>'
                    . '<p class="body-text">During the said inspection, the following regulatory deficiencies were noted:</p>'
                    . '{{deficiencies_table}}'
                    . '<p class="body-text">In view of the foregoing, you are hereby directed to <strong>COMPLY</strong> with and rectify the above-listed deficiencies within <strong>{{cure_period_days}} calendar days</strong> from receipt of this Notice, or on or before <strong>{{compliance_deadline_date}}</strong>.</p>'
                    . '<p class="body-text">You may submit proof of compliance online or present the required documents at the BPLO Compliance Desk for verification and re-inspection. Failure to comply within the prescribed period shall constrain this Office to issue a formal Notice of Violation and impose applicable administrative penalties.</p>'
                    . '<p class="body-text"><strong>For strict compliance.</strong></p>',
                    'Verified by:', '{{lead_inspector_name}}', 'Lead Inspector / BPLO Officer',
                    'Approved by:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'ACKNOWLEDGMENT RECEIPT (For Field / Personal Service)',
                    '<tr><td>Received by: <span class="fill-blank"></span></td><td>Signature: <span class="fill-blank"></span></td></tr><tr><td>Position / Relation: <span class="fill-blank"></span></td><td>Date &amp; Time: <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'notice',
                'template_name' => 'Notice of Violation (NOV)',
                'description' => '2nd Notice for unresolved NTC past deadline or major safety/zoning breach (5-15 days grace period).',
                'content_html' => self::lguComplianceShell(
                    'NOTICE OF VIOLATION',
                    '(Second Notice)',
                    '<p class="body-text">Dear Mr./Ms. {{owner_last_name}}:</p>'
                    . '<p class="body-text">Reference is made to <strong>{{previous_notice_reference}}</strong>. Records of this Office show that as of <strong>{{current_date}}</strong>, your establishment remains in violation of local ordinances and regulatory standards, specifically:</p>'
                    . '{{violations_table}}'
                    . '<p class="body-text"><strong>Total Assessed Administrative Fine / Surcharge (if applicable): PHP {{total_fine_amount}}</strong></p>'
                    . '<p class="body-text">Accordingly, you are hereby given a <strong>FINAL GRACE PERIOD of {{grace_period_days}} calendar days</strong> from receipt hereof, or until <strong>{{nov_deadline_date}}</strong>, to: (1) fully rectify all cited violations; (2) settle the assessed administrative fine at the Office of the Municipal/City Treasurer (Order of Payment No. <strong>{{top_number}}</strong>); and (3) submit proof of compliance and Official Receipt to the BPLO.</p>'
                    . '<p class="body-text">Take notice that failure to heed this Notice of Violation shall result in the issuance of a Show Cause Order for the suspension or revocation of Business Permit No. <strong>{{permit_no}}</strong> and the closure of your establishment.</p>',
                    'Recommending Approval:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'Approved by:', '{{mayor_full_name}}', '{{mayor_title}} (or Authorized Signatory)',
                    'ACKNOWLEDGMENT RECEIPT',
                    '<tr><td>Received by: <span class="fill-blank"></span></td><td>Signature: <span class="fill-blank"></span></td></tr><tr><td>Position / Relation: <span class="fill-blank"></span></td><td>Date &amp; Time: <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'notice',
                'template_name' => 'Show Cause Order (SCO)',
                'description' => 'Administrative hearing summons for ignored NOV or operating outside permitted business line (3-5 days).',
                'content_html' => self::lguComplianceShell(
                    'SHOW CAUSE ORDER',
                    'IN RE: ADMINISTRATIVE CASE FOR SUSPENSION / REVOCATION OF BUSINESS PERMIT NO. {{permit_no}}',
                    '<p class="body-text">GREETINGS:</p>'
                    . '<p class="body-text">Records of the Business Permit and Licensing Office (BPLO) disclose that despite the issuance and service of Notice to Comply No. <strong>{{ntc_control_no}}</strong> dated {{ntc_issue_date}} and Notice of Violation No. <strong>{{nov_control_no}}</strong> dated {{nov_issue_date}}, you have failed and refused to rectify the following persistent violations:</p>'
                    . '{{violations_table}}'
                    . '<p class="body-text">WHEREFORE, pursuant to the authority vested in the Office of the {{mayor_title}} under Section 444 / Section 455 of Republic Act No. 7160 (Local Government Code of 1991) and the Local Revenue Code of {{lgu_name}}, you are hereby <strong>ORDERED</strong> to submit a written explanation and personally appear before the BPLO / Legal Office on <strong>{{hearing_date}}</strong> at <strong>{{hearing_time}}</strong> at <strong>{{hearing_venue}}</strong> to <strong>SHOW CAUSE</strong> why Business Permit No. <strong>{{permit_no}}</strong> issued to <strong>{{business_trade_name}}</strong> should not be SUSPENDED or REVOKED, and why your establishment should not be ordered CLOSED for continued non-compliance.</p>'
                    . '<p class="body-text">Failure to appear and submit your written explanation on the scheduled date and time shall be deemed a waiver of your right to be heard, and this Office shall resolve the matter based on existing records. <strong>SO ORDERED.</strong></p>',
                    'By Authority of the {{mayor_title}}:', '{{legal_officer_name}}', 'Municipal / City Legal Officer',
                    'Recommending Enforcement:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'PROOF OF SERVICE',
                    '<tr><td>Served by: <span class="fill-blank"></span></td><td>Received by: <span class="fill-blank"></span></td></tr><tr><td>Date &amp; Time: <span class="fill-blank"></span></td><td>Remarks (if refused): <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'notice',
                'template_name' => 'Cease and Desist / Closure Order',
                'description' => 'Final enforcement order suspending/revoking permit and sealing premises.',
                'content_html' => self::lguComplianceShell(
                    'CEASE AND DESIST / CLOSURE ORDER',
                    '(Permit Status: {{revoked_or_suspended}})',
                    '<p class="body-text">WHEREAS, <strong>{{business_trade_name}}</strong>, located at {{business_full_address}}, was found operating in violation of {{violated_ordinances_summary}};</p>'
                    . '<p class="body-text">WHEREAS, despite due notice through Notice to Comply No. {{ntc_control_no}}, Notice of Violation No. {{nov_control_no}}, and Show Cause Order No. {{sco_control_no}} dated {{sco_issue_date}}, management failed to comply with mandatory regulatory requirements;</p>'
                    . '<p class="body-text">NOW, THEREFORE, by virtue of the powers vested in me by law as {{mayor_title}} of {{lgu_name}}, Business Permit No. <strong>{{permit_no}}</strong> is hereby ordered <strong>{{revoked_or_suspended}}</strong>, and you are hereby ORDERED TO IMMEDIATELY <strong>CEASE AND DESIST</strong> from operating <strong>{{business_trade_name}}</strong> upon receipt/posting of this Order.</p>'
                    . '<p class="body-text">The Business Permit and Licensing Office (BPLO), in coordination with the Philippine National Police (PNP) &ndash; {{lgu_name}} Station and Barangay {{barangay_name}}, is hereby directed to enforce this Closure Order and affix the official Closure Notice seal on the premises. <strong>SO ORDERED.</strong></p>',
                    'Enforced by:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'Ordered by:', '{{mayor_full_name}}', '{{mayor_title}}',
                    'EXECUTION / POSTING RETURN',
                    '<tr><td>BPLO Enforcer: <span class="fill-blank"></span></td><td>PNP Witness: <span class="fill-blank"></span></td></tr><tr><td>Barangay Official Witness: <span class="fill-blank"></span></td><td>Owner/Rep Signature: <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'issuance',
                'template_name' => 'Certificate of Compliance',
                'description' => 'Regulatory clearance lifting compliance flags and closing the monitoring case.',
                'content_html' => self::lguComplianceShell(
                    'CERTIFICATE OF COMPLIANCE',
                    '(Regulatory Clearance)',
                    '<p class="body-text">THIS IS TO CERTIFY that <strong>{{business_trade_name}}</strong>, operating under Business Permit No. <strong>{{permit_no}}</strong> at {{business_full_address}}, has fully complied with all regulatory requirements and corrective directives cited in Inspection Order No. <strong>{{inspection_order_no}}</strong> (conducted on {{inspection_date}}) and <strong>{{cited_notices_list}}</strong>.</p>'
                    . '<p class="body-text">Based on the Re-Inspection and Verification Report dated <strong>{{reinspection_date}}</strong> submitted by the Joint Inspection Team (JIT) and endorsed by the concerned regulatory offices (<strong>{{clearing_offices_list}}</strong>), all previously noted deficiencies have been duly rectified, and any assessed administrative fines/surcharges have been settled under Official Receipt No. <strong>{{or_number}}</strong> dated {{or_date}}.</p>'
                    . '<p class="body-text">ACCORDINGLY, the compliance flag and administrative hold recorded against Business Permit No. <strong>{{permit_no}}</strong> are hereby <strong>LIFTED AND CLEARED</strong> in the Business Permit and Licensing System (BPLS).</p>',
                    'Verified by:', '{{lead_inspector_name}}', 'Lead Inspector / Compliance Officer',
                    'Approved by:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    '',
                    ''
                ),
                'content_css' => self::complianceCss(),
            ],
            [
                'template_type' => 'issuance',
                'template_name' => 'Order Lifting Closure',
                'description' => 'Mayoral order formally unsealing an establishment and restoring a suspended permit.',
                'content_html' => self::lguComplianceShell(
                    'ORDER LIFTING CLOSURE AND RESTORING PERMIT TO OPERATE',
                    '(Unsealing Authorization)',
                    '<p class="body-text">WHEREAS, on {{closure_execution_date}}, this Office issued and enforced Cease and Desist / Closure Order No. <strong>{{closure_order_control_no}}</strong> against <strong>{{business_trade_name}}</strong>, suspending Business Permit No. <strong>{{permit_no}}</strong> due to {{summary_of_resolved_violations}};</p>'
                    . '<p class="body-text">WHEREAS, on {{compliance_submission_date}}, management submitted verified proof of full compliance and settled all assessed administrative fines, surcharges, and penalties in the total amount of <strong>PHP {{total_paid_amount}}</strong> as evidenced by Official Receipt No. <strong>{{or_number}}</strong> dated {{or_date}};</p>'
                    . '<p class="body-text">WHEREAS, upon conduct of a mandatory re-inspection on {{reinspection_date}}, the Joint Inspection Team (JIT) and BPLO confirmed that the establishment has rectified all cited violations;</p>'
                    . '<p class="body-text">NOW, THEREFORE, by virtue of the authority vested in me by law as {{mayor_title}} of {{lgu_name}}, Cease and Desist / Closure Order No. <strong>{{closure_order_control_no}}</strong> is hereby <strong>LIFTED AND SET ASIDE</strong>, and Business Permit No. <strong>{{permit_no}}</strong> is hereby <strong>RESTORED to ACTIVE status</strong>. <strong>SO ORDERED.</strong></p>',
                    'Recommending Approval:', '{{bplo_head_name}}', 'Head, Business Permit &amp; Licensing Office',
                    'Approved by:', '{{mayor_full_name}}', '{{mayor_title}}',
                    'UNSEALING / EXECUTION RETURN',
                    '<tr><td>BPLO Enforcer: <span class="fill-blank"></span></td><td>PNP Witness: <span class="fill-blank"></span></td></tr><tr><td>Barangay Official Witness: <span class="fill-blank"></span></td><td>Owner/Rep Signature: <span class="fill-blank"></span></td></tr>'
                ),
                'content_css' => self::complianceCss(),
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
            'province_name' => 'Laguna',
            'lgu_type' => 'Municipality',
            'lgu_name' => 'Paete',
            'mayor_title' => 'Municipal Mayor',
            'lgu_address' => 'Municipal Hall, J. Rizal St., Paete, Laguna',
            'bplo_email' => 'bplo@paete.gov.ph',
            'bplo_contact' => '(049) 557-0000',
            'lgu_seal_url' => base_url('assets/images/logo.png'),
            'bplo_or_bagong_pilipinas_logo_url' => base_url('assets/images/logo.png'),
            'notice_control_no' => 'NTC-2026-00012',
            'notice_title' => 'NOTICE TO COMPLY',
            'notice_subtitle' => '(First Notice)',
            'inspection_order_no' => 'IO-2026-00045',
            'inspection_date' => date('Y-m-d', strtotime('-2 days')),
            'reinspection_date' => date('Y-m-d'),
            'owner_last_name' => 'Dela Cruz',
            'business_trade_name' => 'Paete Heritage Crafts',
            'business_full_address' => '124 J. Rizal St., Brgy. Quinale, Paete, Laguna',
            'barangay_name' => 'Quinale',
            'cure_period_days' => '15',
            'compliance_deadline_date' => date('Y-m-d', strtotime('+15 days')),
            'previous_notice_reference' => 'Notice to Comply No. NTC-2026-00012 dated ' . date('Y-m-d', strtotime('-20 days')),
            'ntc_control_no' => 'NTC-2026-00012',
            'ntc_issue_date' => date('Y-m-d', strtotime('-20 days')),
            'nov_control_no' => 'NOV-2026-00004',
            'nov_issue_date' => date('Y-m-d', strtotime('-10 days')),
            'sco_control_no' => 'SCO-2026-00002',
            'sco_issue_date' => date('Y-m-d', strtotime('-4 days')),
            'total_fine_amount' => '2,500.00',
            'grace_period_days' => '10',
            'nov_deadline_date' => date('Y-m-d', strtotime('+10 days')),
            'top_number' => 'TOP-2026-0192',
            'hearing_date' => date('Y-m-d', strtotime('+4 days')),
            'hearing_time' => '10:00 AM',
            'hearing_venue' => 'BPLO / Municipal Legal Office, 2F Municipal Hall',
            'revoked_or_suspended' => 'SUSPENDED',
            'violated_ordinances_summary' => 'Municipal Revenue Code Sec. 4A.02 and Sanitation Code',
            'unresolved_violations_list' => '1. Missing Sanitary Permit; 2. Expired Fire Safety Inspection Certificate',
            'clearance_control_no' => 'COC-2026-00009',
            'cited_notices_list' => 'Notice to Comply No. NTC-2026-00012',
            'clearing_offices_list' => 'BPLO, Sanitation (MHO), BFP',
            'lifting_order_control_no' => 'LCO-2026-00001',
            'closure_execution_date' => date('Y-m-d', strtotime('-7 days')),
            'closure_order_control_no' => 'CDO-2026-00001',
            'summary_of_resolved_violations' => 'unsettled sanitary and fire safety deficiencies',
            'compliance_submission_date' => date('Y-m-d', strtotime('-1 day')),
            'total_paid_amount' => '2,500.00',
            'lead_inspector_name' => 'Engr. Marco R. Santos',
            'bplo_head_name' => 'Atty. Elena V. Reyes',
            'mayor_full_name' => 'Hon. Ronald B. Cosico',
            'legal_officer_name' => 'Atty. Jose L. Mendoza',
            'qr_verification_url' => base_url('business-permits/verify/SAMPLETOKEN123456'),
            'qr_code_data_uri' => '',
            'deficiencies_table' => '<table class="findings-table"><thead><tr><th>Item</th><th>Inspecting Office</th><th>Specific Finding / Deficiency</th><th>Ordinance / Legal Basis</th></tr></thead><tbody><tr><td class="text-center">1</td><td>Sanitation (MHO)</td><td>Expired Health Certificates for 2 staff</td><td>Municipal Sanitation Code Sec. 12</td></tr></tbody></table>',
            'violations_table' => '<table class="findings-table"><thead><tr><th>Item</th><th>Violation Description</th><th>Ordinance / Code Violated</th><th class="text-right">Assessed Fine</th></tr></thead><tbody><tr><td class="text-center">1</td><td>Operating with expired Fire Safety Inspection Certificate</td><td>RA 9514 / Revenue Code Sec. 4A.02</td><td class="text-right">PHP 2,500.00</td></tr></tbody></table>',
        ];
    }

    public function ensureDefaults(): void
    {
        if (! $this->db->tableExists('business_templates')) {
            return;
        }
        foreach (self::starterTemplates() as $starter) {
            $exists = $this->db->table('business_templates')
                ->where([
                    'template_type' => $starter['template_type'],
                    'template_name' => $starter['template_name'],
                ])
                ->countAllResults() > 0;
            if ($exists) {
                continue;
            }
            $hasTypeDefault = $this->db->table('business_templates')
                ->where(['template_type' => $starter['template_type'], 'is_default' => 1])
                ->countAllResults() > 0;
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('business_templates')->insert([
                'template_type' => $starter['template_type'],
                'template_name' => $starter['template_name'],
                'description' => $starter['description'],
                'content_html' => $starter['content_html'],
                'content_css' => $starter['content_css'],
                'is_default' => $hasTypeDefault ? 0 : 1,
                'active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function templateForNoticeType(string $noticeType): ?array
    {
        $this->ensureDefaults();
        $map = [
            'INSPECTION_REPORT' => ['notice', 'Inspection Findings Report'],
            'NTC' => ['notice', 'Notice to Comply (NTC)'],
            'NOV' => ['notice', 'Notice of Violation (NOV)'],
            'SCO' => ['notice', 'Show Cause Order (SCO)'],
            'CLOSURE' => ['notice', 'Cease and Desist / Closure Order'],
            'CLEARANCE' => ['issuance', 'Certificate of Compliance'],
            'LIFTING' => ['issuance', 'Order Lifting Closure'],
        ];
        if (isset($map[$noticeType])) {
            [$type, $name] = $map[$noticeType];
            $row = $this->db->table('business_templates')
                ->where(['template_type' => $type, 'template_name' => $name, 'active' => 1])
                ->get()
                ->getRowArray();
            if ($row !== null) {
                return $row;
            }
        }
        return $this->defaultTemplate(in_array($noticeType, ['CLEARANCE', 'LIFTING'], true) ? 'issuance' : 'notice');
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
        foreach (self::collectionTokens() as $collection => $fields) {
            $allowed[] = $collection;
            foreach ($fields as $field) {
                $allowed[] = $field;
            }
        }
        foreach ($matches as $match) {
            if (! in_array($match[2], $allowed, true)) {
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
        $tokens['province_name'] = (string) ($preferences['province_name'] ?? 'Laguna');
        $tokens['lgu_type'] = (string) ($preferences['lgu_type'] ?? 'Municipality');
        $tokens['lgu_name'] = (string) ($preferences['lgu_name'] ?? 'Paete');
        $tokens['mayor_title'] = (string) ($preferences['mayor_title'] ?? 'Municipal Mayor');
        $tokens['lgu_address'] = (string) ($preferences['lgu_address'] ?? 'Municipal Hall, Paete, Laguna');
        $tokens['bplo_email'] = (string) ($preferences['bplo_email'] ?? 'bplo@paete.gov.ph');
        $tokens['bplo_contact'] = (string) ($preferences['bplo_contact'] ?? '(049) 557-0000');
        $tokens['lgu_seal_url'] = base_url('assets/images/logo.png');
        $tokens['bplo_or_bagong_pilipinas_logo_url'] = base_url('assets/images/logo.png');
        $tokens['owner_last_name'] = $tokens['last_name'];
        $tokens['business_trade_name'] = $tokens['trade_name'] !== '' ? $tokens['trade_name'] : $tokens['business_name'];
        $tokens['business_full_address'] = $tokens['business_address'];
        $tokens['barangay_name'] = $tokens['business_barangay'];
        $tokens['notice_control_no'] = $tokens['reference_no'];
        $tokens['notice_title'] = $tokens['record_title'];
        $tokens['notice_subtitle'] = '';
        $tokens['inspection_order_no'] = '';
        $tokens['inspection_date'] = $tokens['start_date'];
        $tokens['reinspection_date'] = '';
        $tokens['cure_period_days'] = '15';
        $tokens['compliance_deadline_date'] = $tokens['due_date'];
        $tokens['previous_notice_reference'] = '';
        $tokens['ntc_control_no'] = '';
        $tokens['ntc_issue_date'] = '';
        $tokens['nov_control_no'] = '';
        $tokens['nov_issue_date'] = '';
        $tokens['sco_control_no'] = '';
        $tokens['sco_issue_date'] = '';
        $tokens['total_fine_amount'] = '0.00';
        $tokens['grace_period_days'] = '10';
        $tokens['nov_deadline_date'] = $tokens['due_date'];
        $tokens['top_number'] = '';
        $tokens['hearing_date'] = '';
        $tokens['hearing_time'] = '';
        $tokens['hearing_venue'] = 'BPLO / Legal Office';
        $tokens['revoked_or_suspended'] = 'SUSPENDED';
        $tokens['violated_ordinances_summary'] = '';
        $tokens['unresolved_violations_list'] = '';
        $tokens['clearance_control_no'] = $tokens['reference_no'];
        $tokens['cited_notices_list'] = '';
        $tokens['clearing_offices_list'] = '';
        $tokens['lifting_order_control_no'] = $tokens['reference_no'];
        $tokens['closure_execution_date'] = '';
        $tokens['closure_order_control_no'] = '';
        $tokens['summary_of_resolved_violations'] = '';
        $tokens['compliance_submission_date'] = '';
        $tokens['total_paid_amount'] = '0.00';
        $tokens['lead_inspector_name'] = 'BPLO Lead Inspector';
        $tokens['bplo_head_name'] = 'BPLO Head';
        $tokens['mayor_full_name'] = 'Municipal Mayor';
        $tokens['legal_officer_name'] = 'Municipal Legal Officer';
        $tokens['qr_verification_url'] = '';
        $tokens['qr_code_data_uri'] = '';
        $tokens['deficiencies_table'] = '';
        $tokens['violations_table'] = '';

        return $tokens;
    }

    public function render(int $templateId, ?array $record = null, ?array $establishment = null, array $preferences = []): array
    {
        $template = $this->template($templateId);
        if ($template === null) {
            throw new DomainException('Template not found.');
        }

        $tokens = $this->resolveTokens($record, $establishment, $preferences);
        return $this->renderWithTokens($templateId, $tokens);
    }

    public function renderWithTokens(int $templateId, array $tokens): array
    {
        $template = $this->template($templateId);
        if ($template === null) {
            throw new DomainException('Template not found.');
        }

        $html = (string) $template['content_html'];
        $css = (string) ($template['content_css'] ?? '');
        $html = $this->renderPartials($html, $tokens);

        $rawHtmlTokens = ['deficiencies_table', 'violations_table', 'unresolved_violations_list'];
        foreach ($tokens as $key => $value) {
            if (is_array($value)) {
                continue;
            }
            $replacement = in_array($key, $rawHtmlTokens, true) ? (string) $value : esc((string) $value);
            $html = preg_replace('/\{\{\s*' . preg_quote((string) $key, '/') . '\s*\}\}/', $replacement, $html) ?? $html;
        }

        return [
            'template' => $template,
            'html' => $html,
            'css' => $css,
            'tokens' => $tokens,
        ];
    }

    private function renderPartials(string $html, array $tokens): string
    {
        for ($pass = 0; $pass < 5; $pass++) {
            $before = $html;
            $html = preg_replace_callback('/\{\{#([a-zA-Z0-9_]+)\}\}(.*?)\{\{\/\1\}\}/s', static function (array $m) use ($tokens): string {
                $rows = $tokens[$m[1]] ?? [];
                if (! is_array($rows)) {
                    return '';
                }
                $out = '';
                foreach ($rows as $row) {
                    $part = $m[2];
                    foreach ((array) $row as $key => $value) {
                        $part = str_replace('{{' . $key . '}}', esc((string) $value), $part);
                    }
                    $out .= $part;
                }
                return $out;
            }, $html) ?? $html;
            if ($before === $html) {
                break;
            }
        }
        return $html;
    }
}
