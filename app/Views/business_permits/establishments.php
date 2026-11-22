<?= $this->extend('layouts/main'); ?><?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><div><div class="small text-uppercase text-secondary">Business Permit Office</div><h1 class="h3 mb-0">Business establishments</h1></div><div class="d-flex gap-2"><?php if (in_array('imports.manage',$businessPermissions,true)): ?><a class="btn btn-outline-primary" href="<?= base_url('business-permits/imports'); ?>">Import data</a><?php endif; ?><?php if (in_array('establishments.manage',$businessPermissions,true)): ?><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#establishmentModal" data-mode="create">Add establishment</button><?php endif; ?></div></div>
<?= $this->include('business_permits/_nav'); ?>
<form method="get" class="row g-2 mb-3"><div class="col-sm-8 col-lg-5"><label for="business-search" class="visually-hidden">Search establishments</label><input id="business-search" class="form-control" name="q" value="<?= esc($keyword); ?>" placeholder="Search business, BIN, permit, owner or barangay"></div><div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div><?php if ($keyword !== ''): ?><div class="col-auto"><a class="btn btn-link" href="<?= base_url('business-permits/establishments'); ?>">Clear</a></div><?php endif; ?></form>
<div class="table-responsive"><table class="table table-hover table-sm align-middle data-table"><thead><tr><th>Business</th><th>BIN</th><th>Permit No.</th><th>Owner</th><th>Barangay</th><th>Tax year</th><th>Valid until</th><th class="actions-column">Actions</th></tr></thead><tbody>
<?php foreach ($establishments as $row): $data = json_decode($row['raw_data_json'],true) ?: []; ?>
<tr><td><strong><?= esc($row['business_name']); ?></strong><?php if (!empty($row['trade_name'])): ?><div class="small text-secondary"><?= esc($row['trade_name']); ?></div><?php endif; ?></td><td><?= esc($row['business_identification_number']); ?></td><td><?= esc($row['permit_no'] ?? '—'); ?></td><td><?= esc(trim(($row['first_name'] ?? '').' '.($row['last_name'] ?? '')) ?: '—'); ?></td><td><?= esc($row['barangay'] ?? '—'); ?></td><td><?= esc($row['tax_year'] ?? '—'); ?></td><td><?= esc($row['valid_until'] ?? '—'); ?></td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-secondary" title="View establishment" data-bs-toggle="modal" data-bs-target="#viewEstablishmentModal" data-record="<?= esc(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT), 'attr'); ?>">View</button> <?php if (in_array('establishments.manage',$businessPermissions,true)): ?><button type="button" class="btn btn-sm btn-outline-primary" title="Update establishment" data-bs-toggle="modal" data-bs-target="#establishmentModal" data-mode="edit" data-id="<?= (int)$row['id']; ?>" data-record="<?= esc(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT), 'attr'); ?>">Update</button><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
</div>
<div class="modal fade app-form-modal" id="establishmentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form method="post" id="establishmentForm" action="<?= base_url('business-permits/establishments'); ?>"><?= csrf_field(); ?><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="establishmentModalTitle">Add establishment</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3" id="establishmentFields"></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save establishment</button></div></div></form></div></div>
<div class="modal fade" id="viewEstablishmentModal" tabindex="-1" aria-labelledby="viewEstablishmentModalTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h2 class="modal-title h5" id="viewEstablishmentModalTitle">Establishment details</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><ul class="nav nav-tabs mb-3" id="establishmentDetailsTabs" role="tablist" aria-label="Establishment detail categories"><li class="nav-item" role="presentation"><button class="nav-link active" id="detail-tab-establishment" data-bs-toggle="tab" data-bs-target="#detail-pane-establishment" type="button" role="tab" aria-controls="detail-pane-establishment" aria-selected="true">Establishment</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-owner" data-bs-toggle="tab" data-bs-target="#detail-pane-owner" type="button" role="tab" aria-controls="detail-pane-owner" aria-selected="false">Owner/Taxpayer</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-business" data-bs-toggle="tab" data-bs-target="#detail-pane-business" type="button" role="tab" aria-controls="detail-pane-business" aria-selected="false">Business Information</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-permit" data-bs-toggle="tab" data-bs-target="#detail-pane-permit" type="button" role="tab" aria-controls="detail-pane-permit" aria-selected="false">Application &amp; Permit</button></li><li class="nav-item" role="presentation"><button class="nav-link" id="detail-tab-payment" data-bs-toggle="tab" data-bs-target="#detail-pane-payment" type="button" role="tab" aria-controls="detail-pane-payment" aria-selected="false">Payment Details</button></li></ul><div class="tab-content" id="establishmentDetailsPanels"><div class="tab-pane fade show active" id="detail-pane-establishment" role="tabpanel" aria-labelledby="detail-tab-establishment" tabindex="0"><dl class="row g-0 mb-0" data-details-group="establishment"></dl></div><div class="tab-pane fade" id="detail-pane-owner" role="tabpanel" aria-labelledby="detail-tab-owner" tabindex="0"><dl class="row g-0 mb-0" data-details-group="owner"></dl></div><div class="tab-pane fade" id="detail-pane-business" role="tabpanel" aria-labelledby="detail-tab-business" tabindex="0"><dl class="row g-0 mb-0" data-details-group="business"></dl></div><div class="tab-pane fade" id="detail-pane-permit" role="tabpanel" aria-labelledby="detail-tab-permit" tabindex="0"><dl class="row g-0 mb-0" data-details-group="permit"></dl></div><div class="tab-pane fade" id="detail-pane-payment" role="tabpanel" aria-labelledby="detail-tab-payment" tabindex="0"><dl class="row g-0 mb-0" data-details-group="payment"></dl></div></div></div></div></div></div>
<?= $this->section('javascript'); ?><script <?= csp_script_nonce(); ?>>
(()=>{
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
