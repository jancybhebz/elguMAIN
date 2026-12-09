<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;

class TemplateDesignerService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function outputs(): array
    {
        $outputs = [
            'fleet.trip-ticket' => ['module' => 'Fleet', 'name' => 'Trip ticket', 'format' => 'document', 'tokens' => ['trip_ticket_number','document_number','reference_number','status','vehicle','vehicle_code','plate_number','driver','driver_name','license_number','office','destination','purpose','passenger_count','passenger_names','departure_datetime','arrival_datetime','start_odometer','end_odometer','distance_travelled','remarks','verification_code','verification_url','prepared_by','approved_by','system_name','lgu_name','office_name','document_title']],
            'fleet.fuel-slip' => ['module' => 'Fleet', 'name' => 'Fuel slip', 'format' => 'document', 'tokens' => ['fuel_reference_number','document_number','reference_number','status','vehicle','vehicle_code','plate_number','driver','driver_name','fuel_type','liters_issued','unit_cost','total_cost','vendor_name','receipt_number','odometer_reading','remarks','issued_at','verification_code','verification_url','prepared_by','approved_by','system_name','lgu_name','office_name','document_title']],
            'treasury.form51' => ['module' => 'Treasury', 'name' => 'FORM-51 receipt', 'format' => 'document', 'tokens' => ['receipt_header','serial_number','payer_name','source','payment_method','cheque_reference','payment_reference','amount','collected_at','cashier']],
            'waterworks.work-order' => ['module' => 'Waterworks', 'name' => 'Work order', 'format' => 'document', 'tokens' => ['request_number','status','account_number','consumer_name','service_address','contact_number','type_of_service','connection_type','meter_number','remarks','landmarks','work_schedule','date_completed'], 'collections' => ['payments' => ['or_no','payment_amount','remarks','created_at'], 'officers' => ['fullname','position']]],
            'waterworks.billing' => ['module' => 'Waterworks', 'name' => 'Waterworks bill', 'format' => 'document', 'tokens' => ['billing_number','account_number','customer_name','contact_number','service_address','barangay','area','period_covered','reading_date','previous_reading','current_reading','consumption','water_charge','surcharge','adjustments','previous_balance','total_amount','paid_to_date','balance_due','last_payment_receipt','last_payment_date','system_name'], 'collections' => ['payments' => ['receipt_number','payment_date','amount','remaining_balance']]],
            'cims.certificate' => ['module' => 'CIMS', 'name' => 'Certificate', 'format' => 'document', 'tokens' => ['citizen_name','cid','purpose','certificate_no','issued_date','issuing_office','barangay']],
            'cims.citizen-id' => ['module' => 'CIMS', 'name' => 'Citizen ID card', 'format' => 'document', 'tokens' => ['citizen_name','cid','birth_date','barangay','verification_status','issued_date','expiry_date','qr_data_uri','photo_data_uri','notice','system_name']],
            'public-market.lease-agreement' => ['module' => 'Public Market', 'name' => 'Public Market Lease Agreement', 'format' => 'document', 'tokens' => ['agreement_number','assignment_id','status','issued_date','market_name','market_address','office_name','market_administrator','signatory_title','lgu_name','system_name','section_name','stall_number','stall_type','area_sqm','tenant_name','tenant_type','business_name','contact_number','email','address','citizen_cid','lease_start','lease_end','monthly_rent','currency_symbol','terms']],
            'notification.tdms.received' => ['module' => 'Notifications', 'name' => 'Transaction received', 'format' => 'email', 'tokens' => ['transaction_number','subject','citizen_name','verification_url']],
            'notification.tdms.updated' => ['module' => 'Notifications', 'name' => 'Transaction status update', 'format' => 'email', 'tokens' => ['transaction_number','subject','status']],
            'notification.tdms.sms' => ['module' => 'Notifications', 'name' => 'Transaction SMS', 'format' => 'sms', 'tokens' => ['transaction_number','subject','status','verification_url']],
            'notification.cims.email' => ['module' => 'Notifications', 'name' => 'CIMS notification email', 'format' => 'email', 'tokens' => ['subject','body']],
        ];
        if ($this->db->tableExists('cims_certificate_types')) {
            foreach ($this->db->table('cims_certificate_types')->select('code,title')->get()->getResultArray() as $type) {
                $outputs['cims.certificate.'.strtolower((string)$type['code'])] = ['module'=>'CIMS','name'=>'Certificate · '.$type['title'],'format'=>'document','tokens'=>['citizen_name','cid','purpose','certificate_no','issued_date','issuing_office','barangay']];
            }
        }
        return $outputs;
    }

    public function ensureDefaults(): void
    {
        if (! $this->db->tableExists('document_templates')) return;
        $this->importFleetTemplates();
        foreach ($this->outputs() as $code => $output) {
            if ($this->db->table('document_templates')->where('template_code', $code)->countAllResults() > 0) continue;
            [$html, $css] = $this->defaultContent($code);
            if (str_starts_with($code,'cims.certificate.') && $this->db->tableExists('cims_certificate_types')) {
                $type=$this->db->table('cims_certificate_types')->where('code',substr($code,strlen('cims.certificate.')))->get()->getRowArray();
                if($type && trim((string)($type['template_html']??''))!=='')$html=(string)$type['template_html'];
            }
            $this->db->table('document_templates')->insert(['template_code'=>$code,'module_name'=>$output['module'],'template_name'=>$output['name'],'template_format'=>$output['format'],'content_html'=>$html,'content_css'=>$css,'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);
        }
    }

    public function templates(): array
    {
        $this->ensureDefaults();
        return $this->db->table('document_templates')->orderBy('module_name')->orderBy('template_name')->get()->getResultArray();
    }

    public function template(int $id): ?array
    {
        return $this->db->table('document_templates')->where('id', $id)->get()->getRowArray() ?: null;
    }

    public function save(array $data, int $id = 0): int
    {
        $code = trim((string)($data['template_code'] ?? ''));
        $output = $this->outputs()[$code] ?? null;
        $name = trim((string)($data['template_name'] ?? ''));
        $html = trim((string) ($data['content_html'] ?? ''));
        $html = preg_replace('/^\s*<body[^>]*>|<\/body>\s*$/i', '', $html) ?? $html;
        $css = (string)($data['content_css'] ?? '');
        if (! $output || $name === '' || mb_strlen($name) > 120 || mb_strlen($html) > 100000 || mb_strlen($css) > 40000) throw new DomainException('Choose a supported output and enter a template name and content within the size limits.');
        $this->validateContent($html, $css, $output);
        $row = ['template_code'=>$code,'module_name'=>$output['module'],'template_name'=>$name,'template_format'=>$output['format'],'content_html'=>$html,'content_css'=>$css,'active'=>isset($data['active']) && $data['active'] !== '0' ? 1 : 0,'updated_at'=>gmdate('Y-m-d H:i:s')];
        if ($id > 0) {
            if ($this->template($id) === null) throw new DomainException('Template not found.');
            $this->db->table('document_templates')->where('id',$id)->update($row);
            if($row['active'])$this->db->table('document_templates')->where('template_code',$code)->where('id !=',$id)->update(['active'=>0]);
            return $id;
        }
        $row['created_at'] = gmdate('Y-m-d H:i:s');
        $this->db->table('document_templates')->insert($row);
        $newId=(int)$this->db->insertID();
        if($row['active'])$this->db->table('document_templates')->where('template_code',$code)->where('id !=',$newId)->update(['active'=>0]);
        return $newId;
    }

    public function delete(int $id): void
    {
        $template = $this->template($id);
        if ($template === null) throw new DomainException('Template not found.');
        $code=(string)$template['template_code'];
        $this->db->table('document_templates')->where('id',$id)->delete();
        if($this->db->table('document_templates')->where('template_code',$code)->countAllResults()===0){$output=$this->outputs()[$code]??null;if($output){$default=$this->defaultContent($code);$this->db->table('document_templates')->insert(['template_code'=>$code,'module_name'=>$output['module'],'template_name'=>$output['name'],'template_format'=>$output['format'],'content_html'=>$default[0],'content_css'=>$default[1],'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);}}
    }

    public function render(string $code, array $tokens, string $fallback = '', string $fallbackCss = ''): array
    {
        $this->ensureDefaults();
        $row = $this->db->table('document_templates')->where(['template_code'=>$code,'active'=>1])->orderBy('updated_at','DESC')->orderBy('id','DESC')->get()->getRowArray();
        $defaults=$this->defaultContent($code);
        $html = (string)($row['content_html'] ?? ($fallback!==''?$fallback:$defaults[0]));
        $html = preg_replace('/^\s*<body[^>]*>|<\/body>\s*$/i', '', $html) ?? $html;
        $css = (string)($row['content_css'] ?? ($fallbackCss!==''?$fallbackCss:$defaults[1]));
        $html = $this->renderPartials($html, $tokens);
        foreach ($tokens as $key => $value) if (!is_array($value)) $html = str_replace('{{'.$key.'}}', esc((string)$value), $html);
        return ['html'=>$html,'css'=>$css,'tokens'=>$tokens];
    }

    public function renderMessage(string $code, array $tokens, string $fallback): string
    {
        $this->ensureDefaults();
        $row=$this->db->table('document_templates')->where(['template_code'=>$code,'active'=>1])->orderBy('updated_at','DESC')->orderBy('id','DESC')->get()->getRowArray();
        $source=(string)($row['content_html']??$fallback);
        foreach($tokens as $key=>$value) if(!is_array($value)) $source=str_replace('{{'.$key.'}}',(string)$value,$source);
        return trim(strip_tags($source));
    }

    public function renderEmail(string $code, array $tokens, string $fallback): string
    {
        $rendered=$this->render($code,$tokens,$fallback);
        return '<!doctype html><html><head><meta charset="utf-8"><style>'.$rendered['css'].'</style></head><body>'.$rendered['html'].'</body></html>';
    }

    private function validateContent(string $html, string $css, array $output): void
    {
        if (preg_match('/<\s*(script|iframe|object|embed|form|svg|style|link|meta|base)\b|\son[a-z]+\s*=|javascript\s*:/i', $html.$css) || preg_match('/@import|url\s*\(|expression\s*\(|behavior\s*:/i',$html.$css) || preg_match('/(?:href|src|srcset)\s*=\s*[\'\"]\s*(?:https?:|\/\/|data:)/i',$html)) throw new DomainException('Scripts, embedded content, event handlers, external assets, and unsafe URLs are not allowed.');
        preg_match_all('/\{\{\s*([#\/]?)([a-zA-Z0-9_]+)\s*\}\}/', $html.$css, $matches, PREG_SET_ORDER);
        $allowed=$output['tokens'];
        foreach($output['collections']??[] as $collection=>$fields){$allowed[]=$collection;foreach($fields as $field)$allowed[]=$field;}
        foreach($matches as $match) if(!in_array($match[2],$allowed,true)) throw new DomainException('Unsupported template token: '.$match[2]);
    }

    private function renderPartials(string $html, array $tokens): string
    {
        for($pass=0;$pass<5;$pass++){
            $before=$html;
            $html=preg_replace_callback('/\{\{#([a-zA-Z0-9_]+)\}\}(.*?)\{\{\/\1\}\}/s',function($m)use($tokens){$rows=$tokens[$m[1]]??[];if(!is_array($rows))return ''; $out='';foreach($rows as $row){$part=$m[2];foreach((array)$row as $key=>$value)$part=str_replace('{{'.$key.'}}',esc((string)$value),$part);$out.=$part;}return $out;},$html)??$html;
            if($before===$html)break;
        }
        return $html;
    }

    public function defaultContent(string $code): array
    {
        $html=match($code){
            'fleet.trip-ticket'=>'<h1>Trip Ticket</h1><p>{{lgu_name}} · {{office_name}}</p><table><tr><th>Ticket</th><td>{{trip_ticket_number}}</td></tr><tr><th>Status</th><td>{{status}}</td></tr><tr><th>Vehicle / Driver</th><td>{{vehicle}} · {{driver_name}}</td></tr><tr><th>Destination / purpose</th><td>{{destination}} · {{purpose}}</td></tr><tr><th>Passengers</th><td>{{passenger_count}} · {{passenger_names}}</td></tr><tr><th>Departure / arrival</th><td>{{departure_datetime}} · {{arrival_datetime}}</td></tr></table><p>Remarks: {{remarks}}</p><p>Verify: {{verification_url}}</p>',
            'fleet.fuel-slip'=>'<h1>Fuel Slip</h1><p>{{lgu_name}} · {{office_name}}</p><table><tr><th>Reference</th><td>{{fuel_reference_number}}</td></tr><tr><th>Vehicle / driver</th><td>{{vehicle}} · {{driver_name}}</td></tr><tr><th>Fuel</th><td>{{fuel_type}} · {{liters_issued}} L</td></tr><tr><th>Total</th><td>{{total_cost}}</td></tr><tr><th>Vendor / receipt</th><td>{{vendor_name}} · {{receipt_number}}</td></tr></table><p>Verify: {{verification_url}}</p>',
            'treasury.form51'=>'<h1>{{receipt_header}}</h1><p>FORM-51 · Official receipt · No. {{serial_number}}</p><p>Received from: {{payer_name}}</p><p>For: {{source}}</p><p>Method: {{payment_method}}</p><p>Amount: ₱{{amount}}</p><p>Date: {{collected_at}}</p><p>Cashier: {{cashier}}</p>',
            'waterworks.work-order'=>'<h1>Waterworks Work Order</h1><p>Request: {{request_number}} · {{status}}</p><p>Consumer: {{consumer_name}} · {{account_number}}</p><p>Address: {{service_address}}</p><p>Service: {{type_of_service}}</p><p>{{remarks}}</p><h2>Payments</h2>{{#payments}}<p>{{or_no}} · ₱{{payment_amount}} · {{created_at}} {{remarks}}</p>{{/payments}}<h2>Officers</h2>{{#officers}}<p>{{fullname}} · {{position}}</p>{{/officers}}',
            'waterworks.billing'=>'<h1>Waterworks Bill</h1><p>Billing no. {{billing_number}}</p><p>Account: {{account_number}} · {{customer_name}}</p><p>{{service_address}} · {{barangay}} · {{area}}</p><p>Billing period: {{period_covered}}</p><table><tr><th>Reading date</th><td>{{reading_date}}</td></tr><tr><th>Previous reading</th><td>{{previous_reading}}</td></tr><tr><th>Current reading</th><td>{{current_reading}}</td></tr><tr><th>Consumption</th><td>{{consumption}}</td></tr><tr><th>Water charge</th><td>₱{{water_charge}}</td></tr><tr><th>Surcharge</th><td>₱{{surcharge}}</td></tr><tr><th>Meter adjustment</th><td>₱{{adjustments}}</td></tr><tr><th>Previous balance</th><td>₱{{previous_balance}}</td></tr><tr><th>Total</th><td>₱{{total_amount}}</td></tr><tr><th>Paid to date</th><td>₱{{paid_to_date}}</td></tr><tr><th>Balance due</th><td>₱{{balance_due}}</td></tr></table><h2>Payments</h2>{{#payments}}<p>{{payment_date}} · {{receipt_number}} · ₱{{amount}} · Balance ₱{{remaining_balance}}</p>{{/payments}}<p>Last receipt: {{last_payment_receipt}} · {{last_payment_date}}</p>',
            'cims.certificate'=>'<h1>Certification</h1><p>This certifies that {{citizen_name}} ({{cid}}) {{purpose}}.</p><p>Issued {{issued_date}} by {{issuing_office}}.</p><p>Barangay: {{barangay}} · Certificate no. {{certificate_no}}</p>',
            'cims.citizen-id'=>'<div class="citizen-id-card-v2"><div class="citizen-id-card-v2__header"><div class="citizen-id-card-v2__brand">{{system_name}}</div><div class="citizen-id-card-v2__subtitle">Citizen Identification Card</div></div><table class="citizen-id-card-v2__body"><tr><td class="citizen-id-card-v2__photo-col"><img class="citizen-id-card-v2__photo" src="{{photo_data_uri}}" alt="Citizen photo"><div class="citizen-id-card-v2__cid">{{cid}}</div></td><td class="citizen-id-card-v2__info-col"><div class="citizen-id-card-v2__name">{{citizen_name}}</div><div class="citizen-id-card-v2__row"><span class="citizen-id-card-v2__label">Birth Date</span><span class="citizen-id-card-v2__value">{{birth_date}}</span></div><div class="citizen-id-card-v2__row"><span class="citizen-id-card-v2__label">Barangay</span><span class="citizen-id-card-v2__value">{{barangay}}</span></div><div class="citizen-id-card-v2__row"><span class="citizen-id-card-v2__label">Status</span><span class="citizen-id-card-v2__value">{{verification_status}}</span></div><div class="citizen-id-card-v2__row"><span class="citizen-id-card-v2__label">Issued / Valid</span><span class="citizen-id-card-v2__value">{{issued_date}} · {{expiry_date}}</span></div></td><td class="citizen-id-card-v2__qr-col"><div class="citizen-id-card-v2__qr-wrap"><img class="citizen-id-card-v2__qr" src="{{qr_data_uri}}" alt="Citizen QR code"></div><div class="citizen-id-card-v2__qr-caption">Scan to verify</div></td></tr></table><div class="citizen-id-card-v2__notice">{{notice}}</div></div>',
            'public-market.lease-agreement'=>'<div class="lease-doc"><div class="lease-doc__header"><div class="lease-doc__lgu">{{lgu_name}}</div><div class="lease-doc__office">{{office_name}}</div><h1 class="lease-doc__title">PUBLIC MARKET STALL LEASE AGREEMENT</h1><div class="lease-doc__meta">Agreement No. {{agreement_number}} · Status: {{status}}</div></div><p>This Stall Lease Agreement is entered into on <strong>{{issued_date}}</strong> at <strong>{{market_name}}</strong> ({{market_address}}) between <strong>{{lgu_name}}</strong>, represented by <strong>{{market_administrator}}</strong> ({{signatory_title}}), hereinafter referred to as the <strong>LESSOR</strong>, and <strong>{{tenant_name}}</strong>, hereinafter referred to as the <strong>LESSEE</strong>.</p><h2>1. Stall &amp; Tenant Details</h2><table><tr><th>Market Section</th><td>{{section_name}}</td></tr><tr><th>Stall Number / Type</th><td>{{stall_number}} ({{stall_type}})</td></tr><tr><th>Floor Area</th><td>{{area_sqm}}</td></tr><tr><th>Lessee / Tenant</th><td>{{tenant_name}} ({{tenant_type}})</td></tr><tr><th>Business Name</th><td>{{business_name}}</td></tr><tr><th>Citizen ID</th><td>{{citizen_cid}}</td></tr><tr><th>Contact / Email</th><td>{{contact_number}} · {{email}}</td></tr><tr><th>Address</th><td>{{address}}</td></tr></table><h2>2. Lease Period &amp; Rental</h2><table><tr><th>Lease Start Date</th><td>{{lease_start}}</td></tr><tr><th>Lease End Date</th><td>{{lease_end}}</td></tr><tr><th>Monthly Stall Rental</th><td>{{currency_symbol}}{{monthly_rent}}</td></tr></table><h2>3. Terms &amp; Conditions</h2><p class="lease-doc__terms">{{terms}}</p><table class="lease-doc__signatures"><tr><td><div class="lease-doc__sig-line">{{tenant_name}}</div><div class="lease-doc__sig-role">Lessee / Stallholder</div></td><td><div class="lease-doc__sig-line">{{market_administrator}}</div><div class="lease-doc__sig-role">{{signatory_title}}</div></td></tr></table></div>',
            'notification.tdms.received'=>'Your request "{{subject}}" was received. Track it at {{verification_url}}',
            'notification.tdms.updated'=>'The status of your request "{{subject}}" is now {{status}}.',
            'notification.tdms.sms'=>'{{transaction_number}}: {{subject}} is now {{status}}.',
            'notification.cims.email'=>'{{body}}',
            default=>'{{body}}',
        };
        $css='body{font-family:Arial,sans-serif;color:#1f2937;font-size:12px;margin:24px}h1{text-align:center;font-size:20px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #6b7280;padding:7px;text-align:left}th{width:30%}@media print{body{margin:0}}';
        if($code==='cims.citizen-id')$css='.citizen-id-card-v2{width:85.6mm;height:54mm;box-sizing:border-box;border:1px solid #b8cbc6;border-radius:2.5mm;background:#ffffff;color:#183b36;font-family:Arial,DejaVu Sans,sans-serif;position:relative;overflow:hidden}.citizen-id-card-v2__header{background:#183b36;color:#ffffff;padding:1.8mm 4mm;border-bottom:1.5pt solid #a33c32}.citizen-id-card-v2__brand{font-size:6.8pt;font-weight:bold;letter-spacing:0.4pt;text-transform:uppercase;line-height:1.15}.citizen-id-card-v2__subtitle{font-size:5.2pt;letter-spacing:0.6pt;text-transform:uppercase;color:#cde0db;line-height:1.15;margin-top:0.3mm}.citizen-id-card-v2__body{width:100%;border-collapse:collapse;margin:0}.citizen-id-card-v2__body td{border:0;padding:2.5mm 0 0 0;vertical-align:top}.citizen-id-card-v2__photo-col{width:22mm;padding-left:3.5mm !important;padding-right:2.5mm !important;text-align:center}.citizen-id-card-v2__photo{width:18mm;height:22mm;border:1px solid #cbd5e1;border-radius:1mm;display:block;margin:0 auto;object-fit:cover;background:#f8fafc}.citizen-id-card-v2__cid{margin-top:1.2mm;padding:0.6mm 0.6mm;background:#eef4f2;border:1px solid #cde0db;border-radius:0.8mm;font-size:5pt;font-weight:bold;color:#183b36;letter-spacing:0.1pt;white-space:nowrap}.citizen-id-card-v2__info-col{padding-right:2mm !important}.citizen-id-card-v2__name{font-size:8.8pt;font-weight:bold;line-height:1.15;color:#0f2925;text-transform:uppercase;margin-bottom:1.5mm}.citizen-id-card-v2__row{margin-bottom:1mm;line-height:1.15}.citizen-id-card-v2__label{display:block;font-size:5pt;font-weight:bold;text-transform:uppercase;letter-spacing:0.3pt;color:#5c7671}.citizen-id-card-v2__value{display:block;font-size:6.6pt;color:#183b36}.citizen-id-card-v2__qr-col{width:22mm;padding-right:3.5mm !important;text-align:center}.citizen-id-card-v2__qr-wrap{display:inline-block;padding:0.8mm;border:1px solid #d9e4e1;border-radius:1mm;background:#ffffff}.citizen-id-card-v2__qr{width:17mm;height:17mm;display:block}.citizen-id-card-v2__qr-caption{font-size:4.6pt;font-weight:bold;text-transform:uppercase;letter-spacing:0.3pt;color:#4a6661;margin-top:0.8mm}.citizen-id-card-v2__notice{position:absolute;left:0;right:0;bottom:0;background:#f4f7f6;border-top:1px solid #d9e4e1;padding:1.2mm 3.5mm;font-size:5pt;line-height:1.2;color:#4a6661}';
        if($code==='public-market.lease-agreement')$css='.lease-doc{max-width:780px;margin:0 auto;font-family:Arial,sans-serif;color:#1f2937;font-size:12px;line-height:1.55}.lease-doc__header{text-align:center;border-bottom:2px solid #1f2937;padding-bottom:10px;margin-bottom:16px}.lease-doc__lgu{font-size:13px;font-weight:bold;text-transform:uppercase}.lease-doc__office{font-size:11px;color:#4b5563}.lease-doc__title{font-size:18px;margin:8px 0 4px;letter-spacing:0.5px}.lease-doc__meta{font-size:11px;color:#4b5563}.lease-doc h2{font-size:13px;margin:16px 0 6px;text-transform:uppercase;color:#111827}.lease-doc table{width:100%;border-collapse:collapse;margin-bottom:10px}.lease-doc th,.lease-doc td{border:1px solid #9ca3af;padding:6px 8px;text-align:left;vertical-align:top}.lease-doc th{width:32%;background:#f9fafb;font-weight:bold}.lease-doc__terms{white-space:pre-line;border:1px solid #d1d5db;padding:10px;background:#f9fafb}.lease-doc__signatures{margin-top:32px}.lease-doc__signatures td{border:0;width:50%;text-align:center;padding:24px 16px 0}.lease-doc__sig-line{border-top:1px solid #1f2937;padding-top:4px;font-weight:bold}.lease-doc__sig-role{font-size:11px;color:#4b5563}@media print{body{margin:12mm}.lease-doc{max-width:none}}';
        return [$html,$css];
    }

    private function importFleetTemplates(): void
    {
        if(!$this->db->tableExists('fleet_print_templates'))return;
        foreach(['FLEET_TRIP_TICKET'=>'fleet.trip-ticket','FLEET_FUEL_SLIP'=>'fleet.fuel-slip'] as $old=>$code){
            $row=$this->db->table('fleet_print_templates')->where('template_code',$old)->get()->getRowArray();
            if(!$row)continue;
            $combined=(string)($row['header_html']??'').(string)($row['body_html']??'').(string)($row['footer_html']??'');
            if($this->db->table('document_templates')->where('template_code',$code)->countAllResults()===0){$output=$this->outputs()[$code];$this->db->table('document_templates')->insert(['template_code'=>$code,'module_name'=>$output['module'],'template_name'=>$output['name'],'template_format'=>'document','content_html'=>$combined,'content_css'=>(string)($row['css']??''),'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);}
        }
    }
}
