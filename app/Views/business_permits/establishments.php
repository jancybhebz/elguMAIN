<?= $this->extend('layouts/main'); ?><?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><div><div class="small text-uppercase text-secondary">Business Permit Office</div><h1 class="h3 mb-0">Business establishments</h1></div><div class="d-flex gap-2"><?php if (in_array('imports.manage',$businessPermissions,true)): ?><a class="btn btn-outline-primary" href="<?= base_url('business-permits/imports'); ?>">Import data</a><?php endif; ?><?php if (in_array('establishments.manage',$businessPermissions,true)): ?><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#establishmentModal" data-mode="create">Add establishment</button><?php endif; ?></div></div>
<?= $this->include('business_permits/_nav'); ?>
<div class="table-responsive"><table id="establishments-table" class="table table-hover table-sm align-middle"><thead><tr><th>Business</th><th>BIN</th><th>Permit No.</th><th>Owner</th><th>Barangay</th><th>Tax year</th><th>Valid until</th><th class="actions-column">Actions</th></tr></thead><tbody></tbody></table></div>
</div>
<div class="modal fade app-form-modal" id="establishmentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form method="post" id="establishmentForm" action="<?= base_url('business-permits/establishments'); ?>"><?= csrf_field(); ?><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="establishmentModalTitle">Add establishment</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3" id="establishmentFields"></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save establishment</button></div></div></form></div></div>
<div class="modal fade" id="viewEstablishmentModal" tabindex="-1" aria-labelledby="viewEstablishmentModalTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="viewEstablishmentModalTitle">Establishment details</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><ul class="nav nav-tabs mb-3" id="establishmentDetailsTabs" role="tablist" aria-label="Establishment detail categories"><li class="nav-item" role="presentation"><button class="nav-link active" id="detail-tab-establishment" data-bs-toggle="tab" data-bs-target="#detail-pane-establishment" type="button" role="tab" aria-controls="detail-pane-establishment" aria-selected="true">Establishment</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-owner" data-bs-toggle="tab" data-bs-target="#detail-pane-owner" type="button" role="tab" aria-controls="detail-pane-owner" aria-selected="false">Owner/Taxpayer</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-business" data-bs-toggle="tab" data-bs-target="#detail-pane-business" type="button" role="tab" aria-controls="detail-pane-business" aria-selected="false">Business Information</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-permit" data-bs-toggle="tab" data-bs-target="#detail-pane-permit" type="button" role="tab" aria-controls="detail-pane-permit" aria-selected="false">Application &amp; Permit</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-payment" data-bs-toggle="tab" data-bs-target="#detail-pane-payment" type="button" role="tab" aria-controls="detail-pane-payment" aria-selected="false">Payment Details</button></li></ul><div class="tab-content" id="establishmentDetailsPanels"><div class="tab-pane fade show active" id="detail-pane-establishment" role="tabpanel" aria-labelledby="detail-tab-establishment" tabindex="0"><dl class="row g-0 mb-0" data-details-group="establishment"></dl></div><div class="tab-pane fade" id="detail-pane-owner" role="tabpanel" aria-labelledby="detail-tab-owner" tabindex="0"><dl class="row g-0 mb-0" data-details-group="owner"></dl></div><div class="tab-pane fade" id="detail-pane-business" role="tabpanel" aria-labelledby="detail-tab-business" tabindex="0"><dl class="row g-0 mb-0" data-details-group="business"></dl></div><div class="tab-pane fade" id="detail-pane-permit" role="tabpanel" aria-labelledby="detail-tab-permit" tabindex="0"><dl class="row g-0 mb-0" data-details-group="permit"></dl></div><div class="tab-pane fade" id="detail-pane-payment" role="tabpanel" aria-labelledby="detail-tab-payment" tabindex="0"><dl class="row g-0 mb-0" data-details-group="payment"></dl></div></div></div></div></div></div>
<?= $this->section('javascript'); ?><script <?= csp_script_nonce(); ?>>
(()=>{
const canManage=<?= in_array('establishments.manage',$businessPermissions,true) ? 'true' : 'false'; ?>;
const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[char]));
new DataTable('#establishments-table',{processing:true,serverSide:true,responsive:true,pageLength:50,lengthMenu:[10,25,50,100],order:[[0,'asc']],ajax:'<?= base_url('business-permits/api/establishments'); ?>',columns:[
 {data:'business_name',render:(value,type,row)=>type==='display'?'<strong>'+escapeHtml(value)+'</strong>'+(row.trade_name?'<div class="small text-secondary">'+escapeHtml(row.trade_name)+'</div>':''):value},
 {data:'business_identification_number'},{data:'permit_no',defaultContent:'—'},{data:null,render:(row,type,data)=>type==='display'?escapeHtml([data.first_name,data.last_name].filter(Boolean).join(' ')||'—'):[data.first_name,data.last_name].filter(Boolean).join(' ')},
 {data:'barangay',defaultContent:'—'},{data:'tax_year',defaultContent:'—'},{data:'valid_until',defaultContent:'—'},{data:null,orderable:false,searchable:false,defaultContent:''}
],createdRow:(tr,row)=>{const cell=tr.cells[7];const view=document.createElement('button');view.type='button';view.className='btn btn-sm btn-outline-secondary';view.title='View establishment';view.textContent='View';view.dataset.bsToggle='modal';view.dataset.bsTarget='#viewEstablishmentModal';view.dataset.record=JSON.stringify(row.data||{});cell.append(view);if(canManage){const edit=document.createElement('button');edit.type='button';edit.className='btn btn-sm btn-outline-primary ms-1';edit.title='Update establishment';edit.textContent='Update';edit.dataset.bsToggle='modal';edit.dataset.bsTarget='#establishmentModal';edit.dataset.mode='edit';edit.dataset.id=row.id;edit.dataset.record=JSON.stringify(row.data||{});cell.append(edit);}}});
const fields=<?= json_encode(\App\Services\BusinessPermitService::FIELDS,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
const detailGroups={
 establishment:['business_identification_number','permit_no','business_name','trade_name'],
 owner:['last_name','first_name','middle_name','extension_name','sex','tin','registration_no','owner_address','contact_number','email_address'],
 business:['business_address','business_barangay','type_of_business','nature_of_business','capital_investment','capital_investment_breakdown','gross_sales','gross_sales_essential','gross_sales_non_essential','male_employees','female_employees','employee_count','business_area','floor_area','plate_no','remarks'],
 permit:['application_date','application_type','application_method','tax_year','date_issued','valid_until'],
 payment:['mode_of_payment','online_payment','total_amount_paid','or_number','or_date','or_date_2','or_date_3','or_date_4','surcharge','interest']
};
const modal=document.getElementById('establishmentModal'),form=document.getElementById('establishmentForm'),host=document.getElementById('establishmentFields');
const dateKeys=['application_date','or_date','or_date_2','or_date_3','or_date_4','date_issued','valid_until'];
const numericKeys=['capital_investment','gross_sales','total_amount_paid','male_employees','female_employees','employee_count','business_area','floor_area','gross_sales_essential','gross_sales_non_essential','surcharge','interest'];
modal.addEventListener('show.bs.modal',e=>{
 const button=e.relatedTarget,edit=button?.dataset.mode==='edit',data=edit?JSON.parse(button.dataset.record||'{}'):{};
 document.getElementById('establishmentModalTitle').textContent=edit?'Update establishment':'Add establishment';
 form.action=edit?'<?= base_url('business-permits/establishments'); ?>/'+button.dataset.id:'<?= base_url('business-permits/establishments'); ?>';
 host.replaceChildren();
 Object.entries(fields).forEach(([key,label])=>{
  const wrap=document.createElement('div');wrap.className=['business_address','owner_address','capital_investment_breakdown','remarks'].includes(key)?'col-12':'col-md-6';
  if(['or_date_2','or_date_3','or_date_4'].includes(key)){wrap.dataset.orDateSlot=key.slice(-1);wrap.hidden=true;}
  const input=key==='mode_of_payment'?document.createElement('select'):document.createElement('input');
  if(key==='mode_of_payment'){
   input.className='form-select';
   [['','Select payment mode'],['Annual','Annual'],['Bi-annual','Bi-annual'],['Quarterly','Quarterly']].forEach(([value,text])=>{const option=document.createElement('option');option.value=value;option.textContent=text;input.append(option)});
   const current=String(data[key]??'');if(current&&!['Annual','Bi-annual','Quarterly'].includes(current)){const option=document.createElement('option');option.value=current;option.textContent=current;input.append(option)}
  }else{input.type=dateKeys.includes(key)?'date':key==='email_address'?'email':numericKeys.includes(key)?'number':'text';if(numericKeys.includes(key)){input.step='any';input.min='0'}input.className='form-control'}
  input.name=key;input.value=data[key]??'';input.required=['business_identification_number','business_name'].includes(key);
  const labelElement=document.createElement('label');labelElement.className='form-label';labelElement.textContent=label;labelElement.htmlFor='bp-'+key;input.id='bp-'+key;wrap.append(labelElement,input);host.append(wrap);
 });
 const payment=host.querySelector('[name="mode_of_payment"]');
 const updateOrDateFields=()=>{const mode=payment.value.toLowerCase().replace(/[^a-z0-9]/g,'');const maximum=mode.includes('quarter')?4:/^(biannual|semiannual)/.test(mode)?2:1;host.querySelectorAll('[data-or-date-slot]').forEach(slot=>{slot.hidden=Number(slot.dataset.orDateSlot)>maximum})};
 payment.addEventListener('change',updateOrDateFields);updateOrDateFields();
});
 document.getElementById('viewEstablishmentModal').addEventListener('show.bs.modal',e=>{
  const data=JSON.parse(e.relatedTarget?.dataset.record||'{}');
  Object.entries(detailGroups).forEach(([group,keys])=>{
   const list=document.querySelector(`[data-details-group="${group}"]`);list.replaceChildren();
   keys.forEach(key=>{
    const dt=document.createElement('dt');dt.className='col-sm-4 col-lg-3 small text-secondary py-2 border-bottom';dt.textContent=fields[key];
    const dd=document.createElement('dd');dd.className='col-sm-8 col-lg-3 mb-0 py-2 border-bottom text-break';
    const value=data[key];dd.textContent=value===null||value===undefined||String(value).trim()===''?'—':String(value);
    list.append(dt,dd);
   });
  });
 });
})();
</script><?= $this->endSection(); ?><?= $this->endSection(); ?>
